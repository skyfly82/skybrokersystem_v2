<?php

declare(strict_types=1);

namespace App\Domain\Courier\Service;

use App\Domain\Courier\DTO\AuthenticationTokenDTO;
use App\Domain\Courier\Exception\CourierIntegrationException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\Exception\ClientException;
use Symfony\Component\HttpClient\Exception\ServerException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Modern HTTP client handler with comprehensive error handling and retry logic
 * Migrated from CakePHP HTTP patterns to Symfony HttpClient
 */
class HttpClientHandler
{
    private const MAX_RETRIES = 3;
    private const RETRY_DELAY_BASE = 1000; // Base delay in milliseconds
    private const TIMEOUT_DEFAULT = 30;
    private const TIMEOUT_UPLOAD = 120; // For file uploads

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        private ?CircuitBreakerService $circuitBreaker = null
    ) {}

    /**
     * Execute GET request with retry logic
     */
    public function get(
        string $url,
        array $options = [],
        ?AuthenticationTokenDTO $token = null
    ): ResponseInterface {
        return $this->executeRequest('GET', $url, $options, $token);
    }

    /**
     * Execute POST request with retry logic
     */
    public function post(
        string $url,
        array $options = [],
        ?AuthenticationTokenDTO $token = null
    ): ResponseInterface {
        return $this->executeRequest('POST', $url, $options, $token);
    }

    /**
     * Execute PUT request with retry logic
     */
    public function put(
        string $url,
        array $options = [],
        ?AuthenticationTokenDTO $token = null
    ): ResponseInterface {
        return $this->executeRequest('PUT', $url, $options, $token);
    }

    /**
     * Execute DELETE request with retry logic
     */
    public function delete(
        string $url,
        array $options = [],
        ?AuthenticationTokenDTO $token = null
    ): ResponseInterface {
        return $this->executeRequest('DELETE', $url, $options, $token);
    }

    /**
     * Execute PATCH request with retry logic
     */
    public function patch(
        string $url,
        array $options = [],
        ?AuthenticationTokenDTO $token = null
    ): ResponseInterface {
        return $this->executeRequest('PATCH', $url, $options, $token);
    }

    /**
     * Execute request with comprehensive error handling and retry logic
     */
    private function executeRequest(
        string $method,
        string $url,
        array $options = [],
        ?AuthenticationTokenDTO $token = null
    ): ResponseInterface {
        $requestId = $this->generateRequestId();
        $startTime = microtime(true);

        $this->logger->debug("HTTP Request Starting", [
            'request_id' => $requestId,
            'method' => $method,
            'url' => $url,
            'has_auth' => $token !== null,
        ]);

        // Circuit breaker check
        if ($this->circuitBreaker && !$this->circuitBreaker->canExecute($url)) {
            throw new CourierIntegrationException('Circuit breaker is open for endpoint: ' . $url);
        }

        $options = $this->prepareOptions($options, $token);
        $retries = 0;

        while ($retries <= self::MAX_RETRIES) {
            try {
                $response = $this->httpClient->request($method, $url, $options);

                // For streaming responses, we need to start the request
                $statusCode = $response->getStatusCode();

                $this->logRequestCompletion($requestId, $method, $url, $statusCode, $startTime, $retries);

                // Circuit breaker success
                if ($this->circuitBreaker) {
                    $this->circuitBreaker->recordSuccess($url);
                }

                return $response;

            } catch (ClientException $e) {
                $statusCode = $e->getResponse()->getStatusCode();

                // Don't retry client errors (4xx)
                $this->logRequestError($requestId, $method, $url, $statusCode, $e->getMessage(), $startTime, $retries);

                if ($this->circuitBreaker) {
                    $this->circuitBreaker->recordFailure($url);
                }

                throw $this->createCourierException($e, $statusCode);

            } catch (ServerException $e) {
                $statusCode = $e->getResponse()->getStatusCode();
                $retries++;

                $this->logRequestError($requestId, $method, $url, $statusCode, $e->getMessage(), $startTime, $retries);

                if ($retries > self::MAX_RETRIES) {
                    if ($this->circuitBreaker) {
                        $this->circuitBreaker->recordFailure($url);
                    }
                    throw $this->createCourierException($e, $statusCode);
                }

                $this->waitBeforeRetry($retries);

            } catch (\Throwable $e) {
                $retries++;

                $this->logRequestError($requestId, $method, $url, 0, $e->getMessage(), $startTime, $retries);

                if ($retries > self::MAX_RETRIES) {
                    if ($this->circuitBreaker) {
                        $this->circuitBreaker->recordFailure($url);
                    }
                    throw new CourierIntegrationException(
                        "HTTP request failed after {$retries} attempts: {$e->getMessage()}",
                        $e->getCode(),
                        $e
                    );
                }

                $this->waitBeforeRetry($retries);
            }
        }

        throw new CourierIntegrationException('Unexpected error in HTTP request execution');
    }

    /**
     * Prepare HTTP options with authentication and defaults
     */
    private function prepareOptions(array $options, ?AuthenticationTokenDTO $token): array
    {
        $defaultOptions = [
            'timeout' => $options['timeout'] ?? self::TIMEOUT_DEFAULT,
            'headers' => [
                'User-Agent' => 'SkyBrokerSystem/2.0 (Symfony HttpClient)',
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ];

        // Merge headers
        if (isset($options['headers'])) {
            $defaultOptions['headers'] = array_merge($defaultOptions['headers'], $options['headers']);
            unset($options['headers']);
        }

        // Add authentication headers
        if ($token) {
            $authHeaders = $token->getHttpHeaders();
            $defaultOptions['headers'] = array_merge($defaultOptions['headers'], $authHeaders);
        }

        // Special handling for file uploads
        if (isset($options['body']) || isset($options['json'])) {
            $defaultOptions['timeout'] = self::TIMEOUT_UPLOAD;
        }

        return array_merge($defaultOptions, $options);
    }

    /**
     * Wait before retry with exponential backoff
     */
    private function waitBeforeRetry(int $attempt): void
    {
        $delay = self::RETRY_DELAY_BASE * (2 ** ($attempt - 1)); // Exponential backoff
        $jitter = random_int(0, (int)($delay * 0.1)); // Add 10% jitter
        $totalDelay = $delay + $jitter;

        $this->logger->debug("Waiting before retry", [
            'attempt' => $attempt,
            'delay_ms' => $totalDelay,
        ]);

        usleep($totalDelay * 1000); // Convert to microseconds
    }

    /**
     * Create CourierIntegrationException from HTTP exception
     */
    private function createCourierException(\Throwable $e, int $statusCode): CourierIntegrationException
    {
        $message = match($statusCode) {
            400 => 'Bad Request: Invalid request parameters',
            401 => 'Unauthorized: Invalid or expired credentials',
            403 => 'Forbidden: Insufficient permissions',
            404 => 'Not Found: Resource does not exist',
            409 => 'Conflict: Resource already exists or conflict occurred',
            422 => 'Unprocessable Entity: Validation failed',
            429 => 'Too Many Requests: Rate limit exceeded',
            500 => 'Internal Server Error: Courier API error',
            502 => 'Bad Gateway: Courier service unavailable',
            503 => 'Service Unavailable: Courier service temporarily unavailable',
            504 => 'Gateway Timeout: Courier service timeout',
            default => "HTTP Error {$statusCode}: {$e->getMessage()}",
        };

        return new CourierIntegrationException($message, $statusCode, $e);
    }

    /**
     * Generate unique request ID for tracing
     */
    private function generateRequestId(): string
    {
        return substr(md5(uniqid('', true)), 0, 8);
    }

    /**
     * Log successful request completion
     */
    private function logRequestCompletion(
        string $requestId,
        string $method,
        string $url,
        int $statusCode,
        float $startTime,
        int $retries
    ): void {
        $duration = round((microtime(true) - $startTime) * 1000, 2);

        $this->logger->info("HTTP Request Completed", [
            'request_id' => $requestId,
            'method' => $method,
            'url' => $url,
            'status_code' => $statusCode,
            'duration_ms' => $duration,
            'retries' => $retries,
        ]);
    }

    /**
     * Log request error
     */
    private function logRequestError(
        string $requestId,
        string $method,
        string $url,
        int $statusCode,
        string $error,
        float $startTime,
        int $retries
    ): void {
        $duration = round((microtime(true) - $startTime) * 1000, 2);

        $this->logger->error("HTTP Request Error", [
            'request_id' => $requestId,
            'method' => $method,
            'url' => $url,
            'status_code' => $statusCode,
            'error' => $error,
            'duration_ms' => $duration,
            'attempt' => $retries,
        ]);
    }

    /**
     * Parse JSON response with error handling
     */
    public function parseJsonResponse(ResponseInterface $response): array
    {
        try {
            $content = $response->getContent();
            $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($data)) {
                throw new \JsonException('Response is not a JSON array');
            }

            return $data;

        } catch (\JsonException $e) {
            throw new CourierIntegrationException(
                "Invalid JSON response: {$e->getMessage()}",
                0,
                $e
            );
        }
    }

    /**
     * Parse XML response with error handling
     */
    public function parseXmlResponse(ResponseInterface $response): \SimpleXMLElement
    {
        try {
            $content = $response->getContent();

            // Disable external entity loading for security
            $previous = libxml_disable_entity_loader(true);
            $xml = simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NOCDATA);
            libxml_disable_entity_loader($previous);

            if ($xml === false) {
                throw new \Exception('Failed to parse XML response');
            }

            return $xml;

        } catch (\Throwable $e) {
            throw new CourierIntegrationException(
                "Invalid XML response: {$e->getMessage()}",
                0,
                $e
            );
        }
    }

    /**
     * Download file with progress tracking
     */
    public function downloadFile(
        string $url,
        string $destinationPath,
        ?AuthenticationTokenDTO $token = null,
        ?callable $progressCallback = null
    ): string {
        $options = [
            'timeout' => self::TIMEOUT_UPLOAD,
            'on_progress' => $progressCallback,
        ];

        $response = $this->get($url, $options, $token);

        $fileHandle = fopen($destinationPath, 'wb');
        if (!$fileHandle) {
            throw new CourierIntegrationException("Cannot open destination file: {$destinationPath}");
        }

        try {
            foreach ($this->httpClient->stream($response) as $chunk) {
                fwrite($fileHandle, $chunk->getContent());
            }
        } finally {
            fclose($fileHandle);
        }

        return $destinationPath;
    }

    /**
     * Upload file with progress tracking
     */
    public function uploadFile(
        string $url,
        string $filePath,
        array $options = [],
        ?AuthenticationTokenDTO $token = null,
        ?callable $progressCallback = null
    ): ResponseInterface {
        if (!file_exists($filePath)) {
            throw new CourierIntegrationException("File not found: {$filePath}");
        }

        $options['body'] = fopen($filePath, 'rb');
        $options['timeout'] = self::TIMEOUT_UPLOAD;
        $options['on_progress'] = $progressCallback;

        return $this->post($url, $options, $token);
    }
}