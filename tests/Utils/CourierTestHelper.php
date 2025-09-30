<?php

declare(strict_types=1);

namespace App\Tests\Utils;

use App\Domain\Courier\InPost\Service\InPostService;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Test Helper Utilities for Courier Service Testing
 *
 * Provides common utilities and factory methods for testing:
 * - Service instance creation with mocked dependencies
 * - HTTP client mocking and response creation
 * - Test data generation and manipulation
 * - Performance measurement utilities
 * - Logging and debugging helpers
 * - Mock response builders
 */
class CourierTestHelper
{
    // Service Factory Methods

    public static function createInPostService(
        ?HttpClientInterface $httpClient = null,
        ?CourierSecretsService $courierSecretsService = null,
        ?SecretsManagerService $secretManager = null,
        ?LoggerInterface $logger = null,
        ?EventDispatcherInterface $eventDispatcher = null,
        string $environment = 'sandbox'
    ): InPostService {
        return new InPostService(
            $httpClient ?? self::createMockHttpClient(),
            $secretManager ?? self::createMockSecretsManagerService(),
            $courierSecretsService ?? self::createMockCourierSecretsService(),
            $logger ?? new NullLogger(),
            $eventDispatcher ?? new EventDispatcher(),
            $environment
        );
    }

    public static function createMockCourierSecretsService(
        ?string $sandboxApiKey = 'test-sandbox-key',
        ?string $productionApiKey = 'test-production-key'
    ): CourierSecretsService {
        $mock = \PHPUnit\Framework\TestCase::createMock(CourierSecretsService::class);

        $mock->method('getInpostApiKey')
            ->willReturnCallback(function ($environment) use ($sandboxApiKey, $productionApiKey) {
                return $environment === 'production' ? $productionApiKey : $sandboxApiKey;
            });

        return $mock;
    }

    public static function createMockSecretsManagerService(): SecretsManagerService
    {
        return \PHPUnit\Framework\TestCase::createMock(SecretsManagerService::class);
    }

    // HTTP Client Utilities

    public static function createMockHttpClient(array $responses = []): MockHttpClient
    {
        if (empty($responses)) {
            $responses = [self::createSuccessResponse()];
        }

        return new MockHttpClient($responses);
    }

    public static function createSuccessResponse(array $data = []): MockResponse
    {
        $defaultData = [
            'tracking_number' => 'INPOST123456789012345678',
            'id' => 'test-shipment-' . uniqid(),
            'status' => 'created'
        ];

        return new MockResponse(
            json_encode(array_merge($defaultData, $data)),
            [
                'http_code' => 200,
                'response_headers' => [
                    'Content-Type' => 'application/json',
                    'X-Request-ID' => 'req-' . uniqid()
                ]
            ]
        );
    }

    public static function createErrorResponse(
        int $statusCode = 400,
        string $error = 'test_error',
        string $message = 'Test error message',
        array $details = []
    ): MockResponse {
        $responseData = [
            'error' => $error,
            'message' => $message,
            'timestamp' => date('Y-m-d\TH:i:s\Z')
        ];

        if (!empty($details)) {
            $responseData['details'] = $details;
        }

        return new MockResponse(
            json_encode($responseData),
            [
                'http_code' => $statusCode,
                'response_headers' => ['Content-Type' => 'application/json']
            ]
        );
    }

    public static function createRateLimitResponse(int $retryAfter = 60): MockResponse
    {
        return new MockResponse(
            json_encode([
                'error' => 'rate_limit_exceeded',
                'message' => 'Too many requests',
                'retry_after' => $retryAfter
            ]),
            [
                'http_code' => 429,
                'response_headers' => [
                    'Content-Type' => 'application/json',
                    'Retry-After' => (string) $retryAfter,
                    'X-RateLimit-Remaining' => '0',
                    'X-RateLimit-Limit' => '100'
                ]
            ]
        );
    }

    public static function createTimeoutResponse(): MockResponse
    {
        throw new \Symfony\Component\HttpClient\Exception\TransportException('Network timeout');
    }

    // Response Builders

    public static function createShipmentResponseBuilder(): ShipmentResponseBuilder
    {
        return new ShipmentResponseBuilder();
    }

    public static function createTrackingResponseBuilder(): TrackingResponseBuilder
    {
        return new TrackingResponseBuilder();
    }

    public static function createBulkResponses(int $count, bool $includeErrors = false): array
    {
        $responses = [];
        $errorCount = $includeErrors ? (int) ceil($count * 0.1) : 0; // 10% errors

        for ($i = 1; $i <= $count; $i++) {
            if ($includeErrors && $i <= $errorCount) {
                $responses[] = self::createErrorResponse(422, 'validation_failed', "Validation failed for item {$i}");
            } else {
                $responses[] = self::createSuccessResponse([
                    'tracking_number' => sprintf('INPOST12345678901234567%02d', $i),
                    'id' => "bulk-item-{$i}"
                ]);
            }
        }

        return $responses;
    }

    // Performance Utilities

    public static function measureExecutionTime(callable $callable): array
    {
        $memoryBefore = memory_get_usage(true);
        $startTime = microtime(true);

        $result = $callable();

        $endTime = microtime(true);
        $memoryAfter = memory_get_usage(true);

        return [
            'result' => $result,
            'execution_time' => $endTime - $startTime,
            'memory_used' => $memoryAfter - $memoryBefore,
            'peak_memory' => memory_get_peak_usage(true)
        ];
    }

    public static function createPerformanceTracker(): PerformanceTracker
    {
        return new PerformanceTracker();
    }

    // Data Generation Utilities

    public static function generateRandomTrackingNumber(string $prefix = 'INPOST'): string
    {
        $suffix = str_pad((string) random_int(1, 999999999999999999), 18, '0', STR_PAD_LEFT);
        return $prefix . $suffix;
    }

    public static function generateTestEmail(string $prefix = 'test'): string
    {
        return $prefix . '+' . uniqid() . '@courier-test.com';
    }

    public static function generateTestPhoneNumber(): string
    {
        return '+48' . str_pad((string) random_int(100000000, 999999999), 9, '0', STR_PAD_LEFT);
    }

    public static function generateTestAddress(string $city = 'Warsaw'): string
    {
        $streets = ['Marszałkowska', 'Nowy Świat', 'Krakowskie Przedmieście', 'Aleje Jerozolimskie'];
        $street = $streets[array_rand($streets)];
        $number = random_int(1, 100);

        return "ul. {$street} {$number}";
    }

    // Logging Utilities

    public static function createTestLogger(): TestLogger
    {
        return new TestLogger();
    }

    public static function createCapturingLogger(): CapturingLogger
    {
        return new CapturingLogger();
    }

    // Validation Utilities

    public static function validateApiKeyFormat(string $apiKey): bool
    {
        return preg_match('/^[a-zA-Z0-9\-_]{10,}$/', $apiKey) === 1;
    }

    public static function validateTrackingNumberFormat(string $trackingNumber, string $courierType = 'inpost'): bool
    {
        switch (strtolower($courierType)) {
            case 'inpost':
                return preg_match('/^INPOST[A-Z0-9]{18}$/', $trackingNumber) === 1;
            default:
                return strlen($trackingNumber) >= 10;
        }
    }

    public static function sanitizeForTesting(string $input): string
    {
        // Remove potentially dangerous characters for testing
        return preg_replace('/[<>"\'\x00-\x1F\x7F]/', '', $input);
    }

    // Assertion Helpers

    public static function assertArrayStructure(array $expected, array $actual, string $path = ''): void
    {
        foreach ($expected as $key => $value) {
            $currentPath = $path ? "{$path}.{$key}" : $key;

            CourierTestAssertions::assertArrayHasKey($key, $actual, "Missing key at {$currentPath}");

            if (is_array($value)) {
                CourierTestAssertions::assertIsArray($actual[$key], "Expected array at {$currentPath}");
                self::assertArrayStructure($value, $actual[$key], $currentPath);
            } else {
                CourierTestAssertions::assertSame(
                    gettype($value),
                    gettype($actual[$key]),
                    "Type mismatch at {$currentPath}"
                );
            }
        }
    }

    // Test Environment Utilities

    public static function skipIfNoNetwork(): void
    {
        if (!self::hasNetworkAccess()) {
            \PHPUnit\Framework\TestCase::markTestSkipped('Network access required for this test');
        }
    }

    public static function hasNetworkAccess(): bool
    {
        return @fsockopen('8.8.8.8', 53, $errno, $errstr, 1) !== false;
    }

    public static function isInContinuousIntegration(): bool
    {
        return !empty($_ENV['CI']) || !empty($_ENV['CONTINUOUS_INTEGRATION']);
    }

    // Mock Data Providers

    public static function getTestApiKeys(): array
    {
        return [
            'sandbox' => 'test-sandbox-api-key-12345',
            'production' => 'test-production-api-key-67890',
            'invalid' => 'invalid-key',
            'expired' => 'expired-key-12345'
        ];
    }

    public static function getTestCredentials(): array
    {
        return [
            'username' => 'test-user',
            'password' => 'test-password',
            'api_key' => self::getTestApiKeys()['sandbox'],
            'webhook_secret' => 'test-webhook-secret-12345'
        ];
    }
}

/**
 * Helper class for building shipment response data
 */
class ShipmentResponseBuilder
{
    private array $data = [];

    public function __construct()
    {
        $this->data = [
            'tracking_number' => CourierTestHelper::generateRandomTrackingNumber(),
            'id' => 'shipment-' . uniqid(),
            'status' => 'created',
            'calculated_charge_amount' => 15.50,
            'currency' => 'PLN',
            'created_at' => date('Y-m-d\TH:i:s\Z')
        ];
    }

    public function withTrackingNumber(string $trackingNumber): self
    {
        $this->data['tracking_number'] = $trackingNumber;
        return $this;
    }

    public function withStatus(string $status): self
    {
        $this->data['status'] = $status;
        return $this;
    }

    public function withCost(float $cost): self
    {
        $this->data['calculated_charge_amount'] = $cost;
        return $this;
    }

    public function withPaczkomat(string $code): self
    {
        $this->data['custom_attributes'] = ['target_point' => $code];
        return $this;
    }

    public function withError(string $error, string $message): self
    {
        $this->data = [
            'error' => $error,
            'message' => $message,
            'timestamp' => date('Y-m-d\TH:i:s\Z')
        ];
        return $this;
    }

    public function build(): array
    {
        return $this->data;
    }

    public function toMockResponse(int $statusCode = 200): MockResponse
    {
        return new MockResponse(
            json_encode($this->data),
            [
                'http_code' => $statusCode,
                'response_headers' => ['Content-Type' => 'application/json']
            ]
        );
    }
}

/**
 * Helper class for building tracking response data
 */
class TrackingResponseBuilder
{
    private array $data = [];

    public function __construct()
    {
        $this->data = [
            'tracking_number' => CourierTestHelper::generateRandomTrackingNumber(),
            'status' => 'created',
            'tracking' => []
        ];
    }

    public function withTrackingNumber(string $trackingNumber): self
    {
        $this->data['tracking_number'] = $trackingNumber;
        return $this;
    }

    public function withStatus(string $status): self
    {
        $this->data['status'] = $status;
        return $this;
    }

    public function addEvent(string $status, string $description, ?string $location = null, ?string $datetime = null): self
    {
        $this->data['tracking'][] = [
            'datetime' => $datetime ?? date('Y-m-d\TH:i:s\Z'),
            'status' => $status,
            'description' => $description,
            'location' => $location
        ];
        return $this;
    }

    public function withDeliveryDetails(string $deliveredAt, string $location): self
    {
        $this->data['delivered_at'] = $deliveredAt;
        $this->data['status'] = 'delivered';
        $this->addEvent('delivered', 'Package delivered', $location, $deliveredAt);
        return $this;
    }

    public function build(): array
    {
        return $this->data;
    }

    public function toMockResponse(int $statusCode = 200): MockResponse
    {
        return new MockResponse(
            json_encode($this->data),
            [
                'http_code' => $statusCode,
                'response_headers' => ['Content-Type' => 'application/json']
            ]
        );
    }
}

/**
 * Performance tracking utility
 */
class PerformanceTracker
{
    private array $metrics = [];
    private array $timers = [];

    public function startTimer(string $name): void
    {
        $this->timers[$name] = microtime(true);
    }

    public function stopTimer(string $name): float
    {
        if (!isset($this->timers[$name])) {
            throw new \InvalidArgumentException("Timer '{$name}' was not started");
        }

        $duration = microtime(true) - $this->timers[$name];
        $this->metrics[$name] = $duration;
        unset($this->timers[$name]);

        return $duration;
    }

    public function recordMetric(string $name, $value): void
    {
        $this->metrics[$name] = $value;
    }

    public function getMetric(string $name)
    {
        return $this->metrics[$name] ?? null;
    }

    public function getAllMetrics(): array
    {
        return $this->metrics;
    }

    public function reset(): void
    {
        $this->metrics = [];
        $this->timers = [];
    }
}

/**
 * Test logger that captures log entries
 */
class TestLogger extends NullLogger
{
    private array $logs = [];

    public function log($level, $message, array $context = []): void
    {
        $this->logs[] = [
            'level' => $level,
            'message' => $message,
            'context' => $context,
            'timestamp' => microtime(true)
        ];
    }

    public function getLogs(): array
    {
        return $this->logs;
    }

    public function getLogsByLevel(string $level): array
    {
        return array_filter($this->logs, fn($log) => $log['level'] === $level);
    }

    public function hasLog(string $message, string $level = null): bool
    {
        foreach ($this->logs as $log) {
            if ($log['message'] === $message && ($level === null || $log['level'] === $level)) {
                return true;
            }
        }
        return false;
    }

    public function clear(): void
    {
        $this->logs = [];
    }
}

/**
 * Logger that captures all output for verification
 */
class CapturingLogger extends TestLogger
{
    private array $entries = [];

    public function log($level, $message, array $context = []): void
    {
        parent::log($level, $message, $context);
        $this->entries[] = $message . ' ' . json_encode($context);
    }

    public function getEntries(): array
    {
        return $this->entries;
    }
}