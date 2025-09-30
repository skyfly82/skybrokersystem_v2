<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Courier\InPost\Service;

use App\Domain\Courier\InPost\Exception\InPostIntegrationException;
use App\Domain\Courier\InPost\Service\InPostAuthenticationService;
use App\Service\CourierSecretsService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Comprehensive Security and Authentication Tests for InPost Service
 *
 * Tests cover authentication flows, token management, and security scenarios:
 * - OAuth token acquisition and refresh
 * - Token caching and expiration handling
 * - API key validation and rotation
 * - Security headers and HTTPS enforcement
 * - Rate limiting and throttling
 * - Invalid credential handling
 * - Token injection prevention
 * - Concurrent authentication requests
 */
class InPostAuthenticationServiceTest extends TestCase
{
    private HttpClientInterface|MockObject $httpClient;
    private CourierSecretsService|MockObject $courierSecretsService;
    private CacheInterface|MockObject $cache;
    private LoggerInterface|MockObject $logger;
    private InPostAuthenticationService $authService;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->courierSecretsService = $this->createMock(CourierSecretsService::class);
        $this->cache = $this->createMock(CacheInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->authService = new InPostAuthenticationService(
            $this->httpClient,
            $this->courierSecretsService,
            $this->cache,
            $this->logger
        );
    }

    /**
     * @testdox It authenticates successfully with valid API key
     */
    public function testAuthenticateSuccess(): void
    {
        $apiKey = 'valid-api-key-12345';

        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->with('sandbox')
            ->willReturn($apiKey);

        $mockResponse = $this->createMock(ResponseInterface::class);
        $mockResponse->method('getStatusCode')->willReturn(200);
        $mockResponse->method('toArray')->willReturn([
            'access_token' => 'access-token-12345',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'refresh_token' => 'refresh-token-12345'
        ]);

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                'https://api-shipx-pl.easypack24.net/v1/authenticate',
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $apiKey,
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                        'User-Agent' => 'SkyBrokerSystem/1.0'
                    ],
                    'json' => []
                ]
            )
            ->willReturn($mockResponse);

        $cacheItem = $this->createMock(ItemInterface::class);
        $cacheItem->method('expiresAfter')->willReturn($cacheItem);

        $this->cache
            ->expects($this->once())
            ->method('get')
            ->willReturnCallback(function ($key, $callback) use ($cacheItem) {
                return $callback($cacheItem);
            });

        $result = $this->authService->authenticate('sandbox');

        $this->assertEquals('access-token-12345', $result['access_token']);
        $this->assertEquals('Bearer', $result['token_type']);
        $this->assertEquals(3600, $result['expires_in']);
    }

    /**
     * @testdox It returns cached token when still valid
     */
    public function testAuthenticateFromCache(): void
    {
        $cachedToken = [
            'access_token' => 'cached-token-12345',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'created_at' => time()
        ];

        $this->cache
            ->method('get')
            ->willReturn($cachedToken);

        // HTTP client should not be called when using cached token
        $this->httpClient->expects($this->never())->method('request');

        $result = $this->authService->authenticate('sandbox');

        $this->assertEquals('cached-token-12345', $result['access_token']);
    }

    /**
     * @testdox It refreshes expired token automatically
     */
    public function testRefreshExpiredToken(): void
    {
        $expiredToken = [
            'access_token' => 'expired-token',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'refresh_token' => 'refresh-token-12345',
            'created_at' => time() - 7200 // Expired 2 hours ago
        ];

        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn('valid-api-key');

        $refreshResponse = $this->createMock(ResponseInterface::class);
        $refreshResponse->method('getStatusCode')->willReturn(200);
        $refreshResponse->method('toArray')->willReturn([
            'access_token' => 'refreshed-token-12345',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'refresh_token' => 'new-refresh-token'
        ]);

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                'https://api-shipx-pl.easypack24.net/v1/refresh',
                $this->callback(function ($options) {
                    return $options['json']['refresh_token'] === 'refresh-token-12345';
                })
            )
            ->willReturn($refreshResponse);

        $this->cache
            ->method('get')
            ->willReturnCallback(function ($key, $callback) use ($expiredToken) {
                // First call returns expired token, second call should cache new token
                static $callCount = 0;
                if (++$callCount === 1) {
                    return $expiredToken;
                }

                $cacheItem = $this->createMock(ItemInterface::class);
                $cacheItem->method('expiresAfter')->willReturn($cacheItem);
                return $callback($cacheItem);
            });

        $result = $this->authService->authenticate('sandbox');

        $this->assertEquals('refreshed-token-12345', $result['access_token']);
    }

    /**
     * @testdox It handles authentication failure with invalid credentials
     */
    public function testAuthenticateFailureInvalidCredentials(): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn('invalid-api-key');

        $mockResponse = $this->createMock(ResponseInterface::class);
        $mockResponse->method('getStatusCode')->willReturn(401);
        $mockResponse->method('toArray')->willReturn([
            'error' => 'unauthorized',
            'message' => 'Invalid API key'
        ]);

        $this->httpClient->method('request')->willReturn($mockResponse);

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage('Authentication failed: Invalid API key');

        $this->authService->authenticate('sandbox');
    }

    /**
     * @testdox It handles missing API key gracefully
     */
    public function testAuthenticateFailureMissingApiKey(): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn(null);

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage('InPost API key not configured');

        $this->authService->authenticate('sandbox');
    }

    /**
     * @testdox It validates API key format before authentication
     * @dataProvider invalidApiKeyProvider
     */
    public function testValidateApiKeyFormat(string $apiKey, string $expectedError): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn($apiKey);

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage($expectedError);

        $this->authService->authenticate('sandbox');
    }

    public static function invalidApiKeyProvider(): array
    {
        return [
            'too short' => ['abc', 'Invalid API key format'],
            'empty string' => ['', 'InPost API key not configured'],
            'only whitespace' => ['   ', 'Invalid API key format'],
            'contains invalid chars' => ['api-key-with-@-symbol', 'Invalid API key format'],
        ];
    }

    /**
     * @testdox It enforces HTTPS for all authentication requests
     */
    public function testEnforcesHttps(): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn('valid-api-key');

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                $this->stringStartsWith('https://'),
                $this->anything()
            )
            ->willReturn($this->createSuccessResponse());

        $cacheItem = $this->createMock(ItemInterface::class);
        $cacheItem->method('expiresAfter')->willReturn($cacheItem);

        $this->cache
            ->method('get')
            ->willReturnCallback(function ($key, $callback) use ($cacheItem) {
                return $callback($cacheItem);
            });

        $this->authService->authenticate('sandbox');
    }

    /**
     * @testdox It includes security headers in authentication requests
     */
    public function testIncludesSecurityHeaders(): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn('valid-api-key');

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                $this->anything(),
                $this->callback(function ($options) {
                    $headers = $options['headers'];

                    $this->assertArrayHasKey('User-Agent', $headers);
                    $this->assertArrayHasKey('Accept', $headers);
                    $this->assertArrayHasKey('Content-Type', $headers);
                    $this->assertEquals('application/json', $headers['Accept']);
                    $this->assertEquals('application/json', $headers['Content-Type']);

                    return true;
                })
            )
            ->willReturn($this->createSuccessResponse());

        $cacheItem = $this->createMock(ItemInterface::class);
        $cacheItem->method('expiresAfter')->willReturn($cacheItem);

        $this->cache
            ->method('get')
            ->willReturnCallback(function ($key, $callback) use ($cacheItem) {
                return $callback($cacheItem);
            });

        $this->authService->authenticate('sandbox');
    }

    /**
     * @testdox It handles rate limiting during authentication
     */
    public function testHandlesRateLimit(): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn('valid-api-key');

        $mockResponse = $this->createMock(ResponseInterface::class);
        $mockResponse->method('getStatusCode')->willReturn(429);
        $mockResponse->method('getHeaders')->willReturn([
            'retry-after' => ['60'],
            'x-ratelimit-remaining' => ['0'],
            'x-ratelimit-limit' => ['100']
        ]);
        $mockResponse->method('toArray')->willReturn([
            'error' => 'rate_limit_exceeded',
            'message' => 'Too many authentication requests'
        ]);

        $this->httpClient->method('request')->willReturn($mockResponse);

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage('Rate limit exceeded');

        $this->authService->authenticate('sandbox');
    }

    /**
     * @testdox It prevents token injection attacks
     */
    public function testPreventsTokenInjection(): void
    {
        $maliciousApiKey = 'valid-key"; DROP TABLE users; --';

        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn($maliciousApiKey);

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage('Invalid API key format');

        $this->authService->authenticate('sandbox');
    }

    /**
     * @testdox It logs authentication attempts for security monitoring
     */
    public function testLogsAuthenticationAttempts(): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn('valid-api-key');

        $this->httpClient
            ->method('request')
            ->willReturn($this->createSuccessResponse());

        $cacheItem = $this->createMock(ItemInterface::class);
        $cacheItem->method('expiresAfter')->willReturn($cacheItem);

        $this->cache
            ->method('get')
            ->willReturnCallback(function ($key, $callback) use ($cacheItem) {
                return $callback($cacheItem);
            });

        $this->logger
            ->expects($this->atLeastOnce())
            ->method('info')
            ->with(
                $this->stringContains('InPost authentication'),
                $this->callback(function ($context) {
                    $this->assertArrayHasKey('environment', $context);
                    $this->assertEquals('sandbox', $context['environment']);
                    return true;
                })
            );

        $this->authService->authenticate('sandbox');
    }

    /**
     * @testdox It handles concurrent authentication requests safely
     */
    public function testHandlesConcurrentAuthentication(): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn('valid-api-key');

        // Simulate multiple concurrent requests - only one should hit the API
        $callCount = 0;
        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->willReturnCallback(function () use (&$callCount) {
                $callCount++;
                return $this->createSuccessResponse();
            });

        $cacheItem = $this->createMock(ItemInterface::class);
        $cacheItem->method('expiresAfter')->willReturn($cacheItem);

        $this->cache
            ->method('get')
            ->willReturnCallback(function ($key, $callback) use ($cacheItem) {
                // Simulate cache miss for first call, hit for subsequent
                static $firstCall = true;
                if ($firstCall) {
                    $firstCall = false;
                    return $callback($cacheItem);
                }

                return [
                    'access_token' => 'cached-token',
                    'token_type' => 'Bearer',
                    'expires_in' => 3600,
                    'created_at' => time()
                ];
            });

        // Simulate multiple concurrent requests
        $result1 = $this->authService->authenticate('sandbox');
        $result2 = $this->authService->authenticate('sandbox');

        $this->assertEquals(1, $callCount, 'Should only make one API call for concurrent requests');
        $this->assertNotEmpty($result1['access_token']);
        $this->assertNotEmpty($result2['access_token']);
    }

    /**
     * @testdox It validates token response structure
     */
    public function testValidatesTokenResponse(): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn('valid-api-key');

        $mockResponse = $this->createMock(ResponseInterface::class);
        $mockResponse->method('getStatusCode')->willReturn(200);
        $mockResponse->method('toArray')->willReturn([
            'access_token' => '', // Invalid: empty token
            'token_type' => 'Bearer',
            'expires_in' => 3600
        ]);

        $this->httpClient->method('request')->willReturn($mockResponse);

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage('Invalid authentication response');

        $this->authService->authenticate('sandbox');
    }

    /**
     * @testdox It handles network timeouts during authentication
     */
    public function testHandlesNetworkTimeout(): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn('valid-api-key');

        $this->httpClient
            ->method('request')
            ->willThrowException(new \Exception('Network timeout'));

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage('Authentication failed due to network error');

        $this->authService->authenticate('sandbox');
    }

    private function createSuccessResponse(): ResponseInterface
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('toArray')->willReturn([
            'access_token' => 'valid-token-12345',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'refresh_token' => 'refresh-token-12345'
        ]);
        return $response;
    }
}