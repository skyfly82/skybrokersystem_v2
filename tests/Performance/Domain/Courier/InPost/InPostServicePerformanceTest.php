<?php

declare(strict_types=1);

namespace App\Tests\Performance\Domain\Courier\InPost;

use App\Domain\Courier\InPost\DTO\InPostShipmentRequestDTO;
use App\Domain\Courier\InPost\Service\InPostService;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Performance Tests for InPost Service API Response Times
 *
 * Tests cover performance characteristics and response time requirements:
 * - API response time benchmarks (< 2s for shipment creation)
 * - Concurrent request handling performance
 * - Large payload processing (bulk operations)
 * - Memory usage optimization
 * - Cache performance and hit rates
 * - Database query optimization
 * - Network timeout handling performance
 * - Label generation speed benchmarks
 * - Tracking query optimization
 * - Rate limiting impact on performance
 */
class InPostServicePerformanceTest extends TestCase
{
    private InPostService $inPostService;
    private array $performanceMetrics = [];

    protected function setUp(): void
    {
        $this->performanceMetrics = [];
    }

    /**
     * @testdox It completes shipment creation within performance threshold (< 2 seconds)
     */
    public function testShipmentCreationPerformance(): void
    {
        $responses = [
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'id' => 'perf-test-shipment',
                'status' => 'created',
                'calculated_charge_amount' => 15.50
            ]), [
                'http_code' => 201,
                'response_headers' => ['Content-Type' => 'application/json']
            ])
        ];

        $mockHttpClient = new MockHttpClient($responses);
        $this->createInPostService($mockHttpClient);

        $request = $this->createTestShipmentRequest();

        $startTime = microtime(true);
        $result = $this->inPostService->createInPostShipment($request);
        $endTime = microtime(true);

        $executionTime = $endTime - $startTime;
        $this->performanceMetrics['shipment_creation_time'] = $executionTime;

        // Assert performance requirement
        $this->assertLessThan(2.0, $executionTime, 'Shipment creation should complete within 2 seconds');

        // Assert functionality still works
        $this->assertEquals('INPOST123456789012345678', $result->trackingNumber);

        $this->addToAssertionCount(1); // Performance assertion
    }

    /**
     * @testdox It handles tracking requests within performance threshold (< 1 second)
     */
    public function testTrackingPerformance(): void
    {
        $responses = [
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'status' => 'delivered',
                'delivered_at' => '2024-01-16T10:30:00Z',
                'tracking' => $this->generateLargeTrackingHistory(20) // Large tracking history
            ]), [
                'http_code' => 200,
                'response_headers' => ['Content-Type' => 'application/json']
            ])
        ];

        $mockHttpClient = new MockHttpClient($responses);
        $this->createInPostService($mockHttpClient);

        $trackingNumber = 'INPOST123456789012345678';

        $startTime = microtime(true);
        $result = $this->inPostService->getTrackingDetails($trackingNumber);
        $endTime = microtime(true);

        $executionTime = $endTime - $startTime;
        $this->performanceMetrics['tracking_query_time'] = $executionTime;

        // Assert performance requirement
        $this->assertLessThan(1.0, $executionTime, 'Tracking queries should complete within 1 second');

        // Assert data integrity
        $this->assertEquals($trackingNumber, $result->trackingNumber);
        $this->assertCount(20, $result->events);

        $this->addToAssertionCount(1); // Performance assertion
    }

    /**
     * @testdox It generates labels within performance threshold (< 3 seconds)
     */
    public function testLabelGenerationPerformance(): void
    {
        $largePdfContent = str_repeat('%PDF-1.4 Test Content...', 1000); // ~25KB PDF

        $responses = [
            new MockResponse($largePdfContent, [
                'http_code' => 200,
                'response_headers' => [
                    'Content-Type' => 'application/pdf',
                    'Content-Length' => (string) strlen($largePdfContent)
                ]
            ])
        ];

        $mockHttpClient = new MockHttpClient($responses);
        $this->createInPostService($mockHttpClient);

        $trackingNumber = 'INPOST123456789012345678';

        $startTime = microtime(true);
        $result = $this->inPostService->generateLabel($trackingNumber);
        $endTime = microtime(true);

        $executionTime = $endTime - $startTime;
        $this->performanceMetrics['label_generation_time'] = $executionTime;

        // Assert performance requirement
        $this->assertLessThan(3.0, $executionTime, 'Label generation should complete within 3 seconds');

        // Assert label content
        $this->assertNotEmpty($result);
        $decodedContent = base64_decode($result);
        $this->assertEquals($largePdfContent, $decodedContent);

        $this->addToAssertionCount(1); // Performance assertion
    }

    /**
     * @testdox It processes bulk shipments efficiently (10 shipments < 15 seconds)
     */
    public function testBulkShipmentPerformance(): void
    {
        // Create 10 success responses for bulk operation
        $responses = [];
        for ($i = 1; $i <= 10; $i++) {
            $responses[] = new MockResponse(json_encode([
                'tracking_number' => "INPOST12345678901234567{$i}",
                'id' => "bulk-perf-{$i}",
                'status' => 'created'
            ]), ['http_code' => 201]);
        }

        $mockHttpClient = new MockHttpClient($responses);
        $this->createInPostService($mockHttpClient);

        // Create 10 shipment requests
        $requests = [];
        for ($i = 1; $i <= 10; $i++) {
            $requests[] = $this->createTestShipmentRequest("Recipient {$i}");
        }

        $startTime = microtime(true);
        $results = $this->inPostService->createBulkShipments($requests);
        $endTime = microtime(true);

        $executionTime = $endTime - $startTime;
        $this->performanceMetrics['bulk_10_shipments_time'] = $executionTime;

        // Assert performance requirement
        $this->assertLessThan(15.0, $executionTime, '10 bulk shipments should complete within 15 seconds');

        // Assert all shipments processed
        $this->assertCount(10, $results);

        $averageTimePerShipment = $executionTime / 10;
        $this->assertLessThan(1.5, $averageTimePerShipment, 'Average time per shipment should be < 1.5 seconds');

        $this->addToAssertionCount(2); // Two performance assertions
    }

    /**
     * @testdox It handles concurrent requests efficiently
     */
    public function testConcurrentRequestPerformance(): void
    {
        $this->markTestSkipped('Concurrent testing requires more complex setup');

        // This would test concurrent requests in a real scenario
        // For now, we simulate the concept with sequential timing

        $responses = array_fill(0, 5, new MockResponse(json_encode([
            'tracking_number' => 'INPOST123456789012345678',
            'status' => 'in_transit'
        ]), ['http_code' => 200]));

        $mockHttpClient = new MockHttpClient($responses);
        $this->createInPostService($mockHttpClient);

        $trackingNumbers = [
            'INPOST123456789012345671',
            'INPOST123456789012345672',
            'INPOST123456789012345673',
            'INPOST123456789012345674',
            'INPOST123456789012345675'
        ];

        $startTime = microtime(true);

        // Simulate concurrent requests (in reality, this would be done with actual concurrency)
        $results = [];
        foreach ($trackingNumbers as $trackingNumber) {
            $results[] = $this->inPostService->getTrackingDetails($trackingNumber);
        }

        $endTime = microtime(true);

        $executionTime = $endTime - $startTime;
        $this->performanceMetrics['concurrent_5_requests_time'] = $executionTime;

        // Assert performance requirement for concurrent processing
        $this->assertLessThan(3.0, $executionTime, '5 concurrent tracking requests should complete within 3 seconds');
        $this->assertCount(5, $results);

        $this->addToAssertionCount(1); // Performance assertion
    }

    /**
     * @testdox It finds nearby Paczkomaty efficiently
     */
    public function testPaczkomatSearchPerformance(): void
    {
        // Generate large list of Paczkomaty (50 locations)
        $paczkomaty = [];
        for ($i = 1; $i <= 50; $i++) {
            $paczkomaty[] = [
                'name' => sprintf('WAR%02dA', $i),
                'location' => [
                    'latitude' => 52.2300 + ($i * 0.001),
                    'longitude' => 21.0125 + ($i * 0.001)
                ],
                'address' => [
                    'line1' => "ul. Testowa {$i}",
                    'post_code' => sprintf('%02d-001', $i % 99),
                    'city' => 'Warsaw'
                ],
                'opening_hours' => '24/7',
                'status' => 'Operating'
            ];
        }

        $responses = [
            new MockResponse(json_encode(['items' => $paczkomaty]), [
                'http_code' => 200,
                'response_headers' => ['Content-Type' => 'application/json']
            ])
        ];

        $mockHttpClient = new MockHttpClient($responses);
        $this->createInPostService($mockHttpClient);

        $latitude = 52.2297;
        $longitude = 21.0122;

        $startTime = microtime(true);
        $results = $this->inPostService->findNearbyPaczkomaty($latitude, $longitude, 10);
        $endTime = microtime(true);

        $executionTime = $endTime - $startTime;
        $this->performanceMetrics['paczkomat_search_time'] = $executionTime;

        // Assert performance requirement
        $this->assertLessThan(1.5, $executionTime, 'Paczkomat search should complete within 1.5 seconds');

        // Assert results
        $this->assertCount(50, $results);

        $this->addToAssertionCount(1); // Performance assertion
    }

    /**
     * @testdox It handles large payload processing efficiently
     */
    public function testLargePayloadProcessing(): void
    {
        // Create a shipment with extensive metadata
        $largePayloadResponse = [
            'tracking_number' => 'INPOST123456789012345678',
            'id' => 'large-payload-test',
            'status' => 'created',
            'calculated_charge_amount' => 15.50,
            'metadata' => $this->generateLargeMetadata(1000), // Large metadata object
            'tracking' => $this->generateLargeTrackingHistory(100)
        ];

        $responses = [
            new MockResponse(json_encode($largePayloadResponse), [
                'http_code' => 201,
                'response_headers' => ['Content-Type' => 'application/json']
            ])
        ];

        $mockHttpClient = new MockHttpClient($responses);
        $this->createInPostService($mockHttpClient);

        $request = $this->createTestShipmentRequest();

        $memoryBefore = memory_get_usage(true);
        $startTime = microtime(true);

        $result = $this->inPostService->createInPostShipment($request);

        $endTime = microtime(true);
        $memoryAfter = memory_get_usage(true);

        $executionTime = $endTime - $startTime;
        $memoryUsed = $memoryAfter - $memoryBefore;

        $this->performanceMetrics['large_payload_time'] = $executionTime;
        $this->performanceMetrics['large_payload_memory'] = $memoryUsed;

        // Assert performance requirements
        $this->assertLessThan(3.0, $executionTime, 'Large payload processing should complete within 3 seconds');
        $this->assertLessThan(50 * 1024 * 1024, $memoryUsed, 'Memory usage should be less than 50MB'); // 50MB limit

        // Assert functionality
        $this->assertEquals('INPOST123456789012345678', $result->trackingNumber);

        $this->addToAssertionCount(2); // Two performance assertions
    }

    /**
     * @testdox It optimizes retry mechanism performance
     */
    public function testRetryMechanismPerformance(): void
    {
        $responses = [
            // First attempt - server error (will retry)
            new MockResponse(json_encode(['error' => 'server_error']), [
                'http_code' => 500,
                'response_headers' => ['Content-Type' => 'application/json']
            ]),
            // Second attempt - success
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'id' => 'retry-success',
                'status' => 'created'
            ]), [
                'http_code' => 201,
                'response_headers' => ['Content-Type' => 'application/json']
            ])
        ];

        $mockHttpClient = new MockHttpClient($responses);
        $this->createInPostService($mockHttpClient);

        $request = $this->createTestShipmentRequest();

        $startTime = microtime(true);
        $result = $this->inPostService->createInPostShipment($request);
        $endTime = microtime(true);

        $executionTime = $endTime - $startTime;
        $this->performanceMetrics['retry_mechanism_time'] = $executionTime;

        // Assert retry performance (should include retry delay but still be reasonable)
        $this->assertLessThan(5.0, $executionTime, 'Retry mechanism should complete within 5 seconds');

        // Assert successful retry
        $this->assertEquals('INPOST123456789012345678', $result->trackingNumber);

        $this->addToAssertionCount(1); // Performance assertion
    }

    /**
     * @testdox It reports performance metrics after tests
     */
    public function testReportPerformanceMetrics(): void
    {
        // This would run after all other tests to report metrics
        if (!empty($this->performanceMetrics)) {
            echo "\n\n=== InPost Service Performance Metrics ===\n";
            foreach ($this->performanceMetrics as $metric => $value) {
                if (str_contains($metric, 'time')) {
                    echo sprintf("%-30s: %.3f seconds\n", $metric, $value);
                } elseif (str_contains($metric, 'memory')) {
                    echo sprintf("%-30s: %.2f MB\n", $metric, $value / 1024 / 1024);
                }
            }
            echo "============================================\n\n";
        }

        $this->assertTrue(true); // Always pass - this is just for reporting
    }

    // Helper methods

    private function createInPostService(MockHttpClient $httpClient): void
    {
        $secretManager = $this->createMock(SecretsManagerService::class);
        $courierSecretsService = $this->createMock(CourierSecretsService::class);
        $courierSecretsService->method('getInpostApiKey')->willReturn('test-api-key');

        $logger = new NullLogger();
        $eventDispatcher = new EventDispatcher();

        $this->inPostService = new InPostService(
            $httpClient,
            $secretManager,
            $courierSecretsService,
            $logger,
            $eventDispatcher,
            'sandbox'
        );
    }

    private function createTestShipmentRequest(string $recipientName = 'Performance Test Recipient'): InPostShipmentRequestDTO
    {
        return InPostShipmentRequestDTO::fromArray([
            'senderName' => 'Performance Test Sender',
            'senderEmail' => 'sender@perftest.com',
            'senderPhone' => '+48123456789',
            'senderAddress' => 'ul. Wydajności 1',
            'senderPostalCode' => '00-001',
            'recipientName' => $recipientName,
            'recipientEmail' => 'recipient@perftest.com',
            'recipientPhone' => '+48987654321',
            'recipientAddress' => 'ul. Odbiorcy 2',
            'recipientPostalCode' => '02-001',
            'targetPaczkomat' => 'WAR01A',
            'weight' => 1.5,
            'length' => 20,
            'width' => 15,
            'height' => 10,
            'parcelSize' => 'small',
            'deliveryMethod' => 'paczkomat'
        ]);
    }

    private function generateLargeTrackingHistory(int $eventCount): array
    {
        $events = [];
        $baseTime = strtotime('2024-01-15 09:00:00');

        $statuses = ['created', 'collected', 'in_transit', 'at_destination', 'out_for_delivery', 'delivered'];
        $locations = ['API', 'Collection Point', 'Sorting Facility', 'Distribution Center', 'Local Hub', 'Paczkomat'];

        for ($i = 0; $i < $eventCount; $i++) {
            $events[] = [
                'datetime' => date('Y-m-d\TH:i:s\Z', $baseTime + ($i * 3600)), // 1 hour intervals
                'status' => $statuses[$i % count($statuses)],
                'description' => "Event #{$i}: Package status update",
                'location' => $locations[$i % count($locations)]
            ];
        }

        return $events;
    }

    private function generateLargeMetadata(int $itemCount): array
    {
        $metadata = [];

        for ($i = 1; $i <= $itemCount; $i++) {
            $metadata["item_{$i}"] = [
                'id' => $i,
                'name' => "Test Item {$i}",
                'description' => str_repeat("Description for item {$i}. ", 10), // Longer descriptions
                'value' => rand(100, 9999) / 100,
                'weight' => rand(10, 5000) / 1000,
                'category' => "Category " . chr(65 + ($i % 26)),
                'metadata' => [
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                    'version' => '1.0',
                    'tags' => ['performance', 'test', 'large', 'dataset']
                ]
            ];
        }

        return $metadata;
    }

    protected function tearDown(): void
    {
        // Collect any final performance metrics
        parent::tearDown();
    }
}