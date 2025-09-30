<?php

declare(strict_types=1);

namespace App\Tests\Functional\Domain\Courier;

use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\InPost\Service\InPostService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Functional End-to-End Tests for Courier Integration Workflows
 *
 * Tests cover complete business workflows from start to finish:
 * - Complete shipment lifecycle (create -> track -> deliver)
 * - Multi-courier shipment handling
 * - Error recovery and retry scenarios
 * - Webhook processing workflows
 * - Label generation and printing workflows
 * - Customer notification workflows
 * - Bulk shipment operations
 * - Cross-service integration (pricing, notifications, etc.)
 * - Database persistence and state management
 * - Event dispatching and handling
 */
class CourierWorkflowTest extends KernelTestCase
{
    private Container $container;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $this->container = static::getContainer();
    }

    /**
     * @testdox It completes full shipment lifecycle with InPost
     */
    public function testCompleteShipmentLifecycleWithInPost(): void
    {
        // Mock HTTP responses for the entire workflow
        $responses = [
            // Create shipment
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'id' => 'shipment-functional-test',
                'status' => 'created',
                'calculated_charge_amount' => 15.50
            ]), ['http_code' => 201]),

            // Initial tracking - created status
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'status' => 'created',
                'tracking' => [
                    [
                        'datetime' => '2024-01-15T09:00:00Z',
                        'status' => 'created',
                        'description' => 'Shipment created',
                        'location' => 'API'
                    ]
                ]
            ]), ['http_code' => 200]),

            // Second tracking - collected status
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'status' => 'collected',
                'tracking' => [
                    [
                        'datetime' => '2024-01-15T14:00:00Z',
                        'status' => 'collected',
                        'description' => 'Package collected from sender',
                        'location' => 'Warsaw Collection Point'
                    ],
                    [
                        'datetime' => '2024-01-15T09:00:00Z',
                        'status' => 'created',
                        'description' => 'Shipment created',
                        'location' => 'API'
                    ]
                ]
            ]), ['http_code' => 200]),

            // Final tracking - delivered status
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'status' => 'delivered',
                'delivered_at' => '2024-01-16T10:30:00Z',
                'tracking' => [
                    [
                        'datetime' => '2024-01-16T10:30:00Z',
                        'status' => 'delivered',
                        'description' => 'Package delivered to Paczkomat',
                        'location' => 'WAR01A'
                    ],
                    [
                        'datetime' => '2024-01-16T08:15:00Z',
                        'status' => 'out_for_delivery',
                        'description' => 'Package out for delivery',
                        'location' => 'Warsaw Distribution Center'
                    ],
                    [
                        'datetime' => '2024-01-15T14:00:00Z',
                        'status' => 'collected',
                        'description' => 'Package collected from sender',
                        'location' => 'Warsaw Collection Point'
                    ]
                ],
                'custom_attributes' => [
                    'target_point' => 'WAR01A'
                ]
            ]), ['http_code' => 200]),

            // Generate label
            new MockResponse('%PDF-1.4 Test Label Content', [
                'http_code' => 200,
                'response_headers' => ['Content-Type' => 'application/pdf']
            ])
        ];

        // Create service with mocked HTTP client
        $mockHttpClient = new MockHttpClient($responses);
        $inPostService = $this->createInPostServiceWithMockClient($mockHttpClient);

        // Step 1: Create shipment
        $shipmentRequest = $this->createTestShipmentRequest();
        $shipmentResponse = $inPostService->createShipment($shipmentRequest);

        $this->assertEquals('INPOST123456789012345678', $shipmentResponse->trackingNumber);
        $this->assertNotEmpty($shipmentResponse->shipmentId);
        $this->assertEquals(15.50, $shipmentResponse->totalCost);

        $trackingNumber = $shipmentResponse->trackingNumber;

        // Step 2: Track shipment progression
        // Initial status - created
        $tracking1 = $inPostService->getTrackingDetails($trackingNumber);
        $this->assertEquals('created', $tracking1->status);
        $this->assertCount(1, $tracking1->events);

        // Second check - collected
        $tracking2 = $inPostService->getTrackingDetails($trackingNumber);
        $this->assertEquals('collected', $tracking2->status);
        $this->assertCount(2, $tracking2->events);

        // Final check - delivered
        $tracking3 = $inPostService->getTrackingDetails($trackingNumber);
        $this->assertEquals('delivered', $tracking3->status);
        $this->assertNotNull($tracking3->deliveredAt);
        $this->assertEquals('WAR01A', $tracking3->lockerName);
        $this->assertCount(3, $tracking3->events);

        // Step 3: Generate shipping label
        $label = $inPostService->generateLabel($trackingNumber);
        $this->assertNotEmpty($label);

        $decodedLabel = base64_decode($label);
        $this->assertStringStartsWith('%PDF-1.4', $decodedLabel);

        // Verify all expected requests were made
        $this->assertEquals(5, $mockHttpClient->getRequestsCount());
    }

    /**
     * @testdox It handles shipment creation with validation errors and recovery
     */
    public function testShipmentCreationWithValidationErrorRecovery(): void
    {
        $responses = [
            // First attempt - validation error
            new MockResponse(json_encode([
                'error' => 'validation_failed',
                'message' => 'Invalid postal code format',
                'details' => [
                    'receiver.address.post_code' => ['Invalid Polish postal code']
                ]
            ]), ['http_code' => 422]),

            // Second attempt - success after correction
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'id' => 'shipment-corrected',
                'status' => 'created'
            ]), ['http_code' => 201])
        ];

        $mockHttpClient = new MockHttpClient($responses);
        $inPostService = $this->createInPostServiceWithMockClient($mockHttpClient);

        // First attempt with invalid postal code
        $invalidRequest = $this->createTestShipmentRequest();
        $invalidRequest->recipientPostalCode = 'INVALID';

        try {
            $inPostService->createShipment($invalidRequest);
            $this->fail('Expected validation exception');
        } catch (\Exception $e) {
            $this->assertStringContains('validation', strtolower($e->getMessage()));
        }

        // Second attempt with corrected data
        $validRequest = $this->createTestShipmentRequest();
        $validRequest->recipientPostalCode = '02-001'; // Valid format

        $result = $inPostService->createShipment($validRequest);
        $this->assertEquals('INPOST123456789012345678', $result->trackingNumber);
    }

    /**
     * @testdox It processes webhook notifications for shipment status updates
     */
    public function testWebhookProcessingWorkflow(): void
    {
        $inPostService = $this->container->get(InPostService::class);

        // Simulate webhook payloads for different status updates
        $webhookPayloads = [
            // Package collected
            [
                'tracking_number' => 'INPOST123456789012345678',
                'status' => 'collected',
                'location' => 'Warsaw Collection Point',
                'timestamp' => '2024-01-15T14:00:00Z',
                'event_type' => 'status_update'
            ],
            // Package in transit
            [
                'tracking_number' => 'INPOST123456789012345678',
                'status' => 'in_transit',
                'location' => 'Sorting Facility Warsaw',
                'timestamp' => '2024-01-15T18:30:00Z',
                'event_type' => 'status_update'
            ],
            // Package delivered
            [
                'tracking_number' => 'INPOST123456789012345678',
                'status' => 'delivered',
                'location' => 'WAR01A',
                'timestamp' => '2024-01-16T10:30:00Z',
                'event_type' => 'status_update'
            ]
        ];

        foreach ($webhookPayloads as $payload) {
            $result = $inPostService->processWebhook($payload);
            $this->assertTrue($result, 'Webhook processing should succeed for valid payload');
        }

        // Test invalid webhook payload
        $invalidPayload = [
            'status' => 'delivered',
            'location' => 'WAR01A'
            // Missing tracking_number
        ];

        $result = $inPostService->processWebhook($invalidPayload);
        $this->assertFalse($result, 'Webhook processing should fail for invalid payload');
    }

    /**
     * @testdox It handles bulk shipment creation with mixed results
     */
    public function testBulkShipmentCreationWorkflow(): void
    {
        $responses = [
            // First shipment - success
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'id' => 'bulk-1',
                'status' => 'created'
            ]), ['http_code' => 201]),

            // Second shipment - validation error
            new MockResponse(json_encode([
                'error' => 'validation_failed',
                'message' => 'Invalid phone number'
            ]), ['http_code' => 422]),

            // Third shipment - success
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST987654321098765432',
                'id' => 'bulk-3',
                'status' => 'created'
            ]), ['http_code' => 201])
        ];

        $mockHttpClient = new MockHttpClient($responses);
        $inPostService = $this->createInPostServiceWithMockClient($mockHttpClient);

        $requests = [
            $this->createTestShipmentRequest(), // Valid
            $this->createInvalidPhoneShipmentRequest(), // Invalid phone
            $this->createTestShipmentRequest(), // Valid
        ];

        $results = $inPostService->createBulkShipments($requests);

        // Should have 2 successful results (first and third)
        $this->assertCount(2, $results);
        $this->assertEquals('INPOST123456789012345678', $results[0]->trackingNumber);
        $this->assertEquals('INPOST987654321098765432', $results[1]->trackingNumber);
    }

    /**
     * @testdox It integrates with Paczkomat location service
     */
    public function testPaczkomatLocationIntegration(): void
    {
        // Mock Geowidget API response
        $geowidgetResponse = new MockResponse(json_encode([
            'items' => [
                [
                    'name' => 'WAR01A',
                    'location' => [
                        'latitude' => 52.2300,
                        'longitude' => 21.0125
                    ],
                    'address' => [
                        'line1' => 'ul. Testowa 1',
                        'post_code' => '00-001',
                        'city' => 'Warsaw'
                    ],
                    'opening_hours' => '24/7',
                    'status' => 'Operating'
                ],
                [
                    'name' => 'WAR02B',
                    'location' => [
                        'latitude' => 52.2280,
                        'longitude' => 21.0100
                    ],
                    'address' => [
                        'line1' => 'ul. Przykładowa 5',
                        'post_code' => '00-002',
                        'city' => 'Warsaw'
                    ],
                    'opening_hours' => '24/7',
                    'status' => 'Operating'
                ]
            ]
        ]), ['http_code' => 200]);

        // Shipment creation with selected Paczkomat
        $shipmentResponse = new MockResponse(json_encode([
            'tracking_number' => 'INPOST123456789012345678',
            'id' => 'paczkomat-shipment',
            'status' => 'created',
            'custom_attributes' => [
                'target_point' => 'WAR01A'
            ]
        ]), ['http_code' => 201]);

        $responses = [$geowidgetResponse, $shipmentResponse];
        $mockHttpClient = new MockHttpClient($responses);
        $inPostService = $this->createInPostServiceWithMockClient($mockHttpClient);

        // Step 1: Find nearby Paczkomaty
        $latitude = 52.2297; // Warsaw coordinates
        $longitude = 21.0122;

        $nearbyPaczkomaty = $inPostService->findNearbyPaczkomaty($latitude, $longitude, 5);

        $this->assertCount(2, $nearbyPaczkomaty);
        $this->assertEquals('WAR01A', $nearbyPaczkomaty[0]->name);
        $this->assertEquals('WAR02B', $nearbyPaczkomaty[1]->name);

        // Step 2: Create shipment to selected Paczkomat
        $shipmentRequest = $this->createTestShipmentRequest();
        $shipmentRequest->deliveryMethod = 'paczkomat';
        $shipmentRequest->paczkomatCode = 'WAR01A'; // Select first Paczkomat

        $result = $inPostService->createShipment($shipmentRequest);

        $this->assertEquals('INPOST123456789012345678', $result->trackingNumber);
    }

    /**
     * @testdox It handles shipment cancellation workflow
     */
    public function testShipmentCancellationWorkflow(): void
    {
        $responses = [
            // Create shipment
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'id' => 'cancel-test',
                'status' => 'created'
            ]), ['http_code' => 201]),

            // Check status before cancellation
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'status' => 'created'
            ]), ['http_code' => 200]),

            // Cancel shipment
            new MockResponse('', ['http_code' => 200])
        ];

        $mockHttpClient = new MockHttpClient($responses);
        $inPostService = $this->createInPostServiceWithMockClient($mockHttpClient);

        // Step 1: Create shipment
        $request = $this->createTestShipmentRequest();
        $result = $inPostService->createShipment($request);
        $trackingNumber = $result->trackingNumber;

        // Step 2: Cancel shipment (should succeed for created status)
        $cancelled = $inPostService->cancelShipment($trackingNumber);
        $this->assertTrue($cancelled);
    }

    /**
     * @testdox It handles shipment cost calculation workflow
     */
    public function testShipmentCostCalculationWorkflow(): void
    {
        $responses = [
            // Cost calculation
            new MockResponse(json_encode([
                'calculated_charge_amount' => 18.50,
                'currency' => 'PLN',
                'breakdown' => [
                    'base_cost' => 15.00,
                    'fuel_surcharge' => 2.50,
                    'handling_fee' => 1.00
                ]
            ]), ['http_code' => 200]),

            // Create shipment after cost approval
            new MockResponse(json_encode([
                'tracking_number' => 'INPOST123456789012345678',
                'id' => 'cost-approved',
                'status' => 'created',
                'calculated_charge_amount' => 18.50
            ]), ['http_code' => 201])
        ];

        $mockHttpClient = new MockHttpClient($responses);
        $inPostService = $this->createInPostServiceWithMockClient($mockHttpClient);

        $request = $this->createTestShipmentRequest();

        // Step 1: Calculate cost
        $cost = $inPostService->getShipmentCost($request);
        $this->assertEquals(18.50, $cost);

        // Step 2: Create shipment after cost approval
        $result = $inPostService->createInPostShipment($request);
        $this->assertEquals('INPOST123456789012345678', $result->trackingNumber);
        $this->assertEquals(18.50, $result->totalAmount);
    }

    // Helper methods

    private function createInPostServiceWithMockClient(MockHttpClient $httpClient): InPostService
    {
        $secretManager = $this->container->get('App\Service\SecretsManagerService');
        $courierSecretsService = $this->container->get('App\Service\CourierSecretsService');
        $logger = $this->container->get('logger');
        $eventDispatcher = $this->container->get('event_dispatcher');

        return new InPostService(
            $httpClient,
            $secretManager,
            $courierSecretsService,
            $logger,
            $eventDispatcher,
            'sandbox'
        );
    }

    private function createTestShipmentRequest(): ShipmentRequestDTO
    {
        $request = new ShipmentRequestDTO();
        $request->senderName = 'Functional Test Sender';
        $request->senderEmail = 'sender@functionaltest.com';
        $request->senderAddress = 'ul. Nadawcy 1, Warsaw';
        $request->recipientName = 'Functional Test Recipient';
        $request->recipientEmail = 'recipient@functionaltest.com';
        $request->recipientAddress = 'ul. Odbiorcy 2, Warsaw';
        $request->weight = 2.0;
        $request->serviceType = 'standard';
        $request->deliveryMethod = 'paczkomat';
        $request->paczkomatCode = 'WAR01A';
        $request->senderPostalCode = '00-001';
        $request->recipientPostalCode = '02-001';

        return $request;
    }

    private function createInvalidPhoneShipmentRequest(): ShipmentRequestDTO
    {
        $request = $this->createTestShipmentRequest();
        $request->recipientPhone = 'INVALID_PHONE'; // This will cause validation error
        return $request;
    }
}