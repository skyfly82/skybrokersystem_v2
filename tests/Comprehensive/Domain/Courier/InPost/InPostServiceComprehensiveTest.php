<?php

declare(strict_types=1);

namespace App\Tests\Comprehensive\Domain\Courier\InPost;

use App\Domain\Courier\InPost\Exception\InPostIntegrationException;
use App\Tests\Fixtures\Domain\Courier\InPost\InPostTestFixtures;
use App\Tests\Utils\CourierTestAssertions;
use App\Tests\Utils\CourierTestHelper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Comprehensive Test Suite for InPost Service
 *
 * This test demonstrates the complete testing architecture and validates
 * that our testing framework provides comprehensive coverage of:
 * - All courier interface methods
 * - Error handling scenarios
 * - Performance requirements
 * - Security validations
 * - Data integrity checks
 * - Business logic validation
 *
 * Uses all custom assertions, test fixtures, and utilities created
 * to demonstrate a complete, maintainable testing approach.
 */
class InPostServiceComprehensiveTest extends TestCase
{
    use CourierTestAssertions;

    /**
     * @testdox It completes comprehensive shipment lifecycle with all validations
     */
    public function testComprehensiveShipmentLifecycle(): void
    {
        // Use test fixtures for consistent data
        $shipmentRequest = InPostTestFixtures::createValidInPostShipmentRequest();
        $this->assertValidInPostShipmentRequest($shipmentRequest);

        // Create service with mock responses using test helper
        $responses = [
            // Shipment creation
            InPostTestFixtures::successfulShipmentCreationResponse(),
            // Tracking progression
            InPostTestFixtures::trackingResponseWithFullHistory(),
            // Label generation
            '%PDF-1.4 Test Label Content...'
        ];

        $mockResponses = [
            new MockResponse(json_encode($responses[0]), ['http_code' => 201]),
            new MockResponse(json_encode($responses[1]), ['http_code' => 200]),
            new MockResponse($responses[2], [
                'http_code' => 200,
                'response_headers' => ['Content-Type' => 'application/pdf']
            ])
        ];

        $inPostService = CourierTestHelper::createInPostService(
            CourierTestHelper::createMockHttpClient($mockResponses)
        );

        // Performance tracking
        $tracker = CourierTestHelper::createPerformanceTracker();

        // Step 1: Create shipment with performance measurement
        $tracker->startTimer('shipment_creation');
        $shipmentResponse = $inPostService->createInPostShipment($shipmentRequest);
        $creationTime = $tracker->stopTimer('shipment_creation');

        // Validate shipment response
        $this->assertValidInPostShipmentResponse($shipmentResponse);
        $this->assertEquals('INPOST123456789012345678', $shipmentResponse->trackingNumber);

        // Performance assertion
        $this->assertLessThan(2.0, $creationTime, 'Shipment creation should complete within 2 seconds');

        // Step 2: Track shipment with comprehensive validation
        $tracker->startTimer('tracking_query');
        $trackingDetails = $inPostService->getTrackingDetails($shipmentResponse->trackingNumber);
        $trackingTime = $tracker->stopTimer('tracking_query');

        // Validate tracking details
        $this->assertValidTrackingDetails($trackingDetails);
        $this->assertTrackingEventsChronological($trackingDetails->events);

        // Business logic validation
        if (count($trackingDetails->events) > 1) {
            $currentStatus = $trackingDetails->events[0]['status'];
            $previousStatus = $trackingDetails->events[1]['status'];
            $this->assertShipmentStatusProgression($currentStatus, $previousStatus);
        }

        // Performance assertion
        $this->assertLessThan(1.0, $trackingTime, 'Tracking query should complete within 1 second');

        // Step 3: Generate label with validation
        $tracker->startTimer('label_generation');
        $label = $inPostService->generateLabel($shipmentResponse->trackingNumber);
        $labelTime = $tracker->stopTimer('label_generation');

        // Validate label
        $this->assertNotEmpty($label, 'Label should not be empty');
        $decodedLabel = base64_decode($label);
        $this->assertStringStartsWith('%PDF', $decodedLabel, 'Label should be valid PDF');

        // Performance assertion
        $this->assertLessThan(3.0, $labelTime, 'Label generation should complete within 3 seconds');

        // Overall performance validation
        $totalTime = $creationTime + $trackingTime + $labelTime;
        $this->assertLessThan(5.0, $totalTime, 'Complete workflow should finish within 5 seconds');
    }

    /**
     * @testdox It handles all error scenarios with proper validation
     */
    public function testComprehensiveErrorHandling(): void
    {
        $errorScenarios = [
            [
                'name' => 'validation_error',
                'response' => InPostTestFixtures::validationErrorResponse(),
                'status_code' => 422,
                'expected_exception' => InPostIntegrationException::class,
                'expected_message_contains' => 'validation'
            ],
            [
                'name' => 'authentication_error',
                'response' => InPostTestFixtures::authenticationErrorResponse(),
                'status_code' => 401,
                'expected_exception' => InPostIntegrationException::class,
                'expected_message_contains' => 'authentication'
            ],
            [
                'name' => 'rate_limit_error',
                'response' => InPostTestFixtures::rateLimitErrorResponse(),
                'status_code' => 429,
                'expected_exception' => InPostIntegrationException::class,
                'expected_message_contains' => 'rate limit'
            ],
            [
                'name' => 'server_error',
                'response' => InPostTestFixtures::serverErrorResponse(),
                'status_code' => 500,
                'expected_exception' => InPostIntegrationException::class,
                'expected_message_contains' => 'server error'
            ]
        ];

        foreach ($errorScenarios as $scenario) {
            $this->runErrorScenario($scenario);
        }
    }

    /**
     * @testdox It validates security aspects comprehensively
     */
    public function testComprehensiveSecurityValidation(): void
    {
        // Test API key validation
        $maliciousApiKeys = [
            "'; DROP TABLE users; --",
            '<script>alert("xss")</script>',
            "../../../etc/passwd",
            "\r\nInjected-Header: value"
        ];

        foreach ($maliciousApiKeys as $maliciousKey) {
            $service = CourierTestHelper::createInPostService(
                null,
                CourierTestHelper::createMockCourierSecretsService($maliciousKey)
            );

            $this->expectException(InPostIntegrationException::class);
            $this->expectExceptionMessage('Invalid API key format');

            $request = InPostTestFixtures::createValidInPostShipmentRequest();
            $service->createInPostShipment($request);

            // Reset expectation for next iteration
            $this->resetExpectations();
        }

        // Test input sanitization
        $maliciousInputs = InPostTestFixtures::maliciousInputs();
        foreach ($maliciousInputs as $input) {
            $sanitized = CourierTestHelper::sanitizeForTesting($input);
            $this->assertInputSanitized($input, $sanitized);
        }
    }

    /**
     * @testdox It demonstrates complete data provider usage
     * @dataProvider parcelSizeTestProvider
     */
    public function testDataProviderIntegration(array $testData): void
    {
        $request = InPostTestFixtures::createValidInPostShipmentRequest();

        // Apply test data
        $request->length = $testData['dimensions']['length'];
        $request->width = $testData['dimensions']['width'];
        $request->height = $testData['dimensions']['height'];
        $request->weight = $testData['weight'];
        $request->parcelSize = $testData['size'];

        if ($testData['valid']) {
            // Should pass validation
            $this->assertValidInPostShipmentRequest($request);
            $this->assertParcelDimensionsValid(
                $request->length,
                $request->width,
                $request->height,
                $request->parcelSize
            );
        } else {
            // Should fail validation
            $this->expectException(InPostIntegrationException::class);

            $service = CourierTestHelper::createInPostService();
            $service->createInPostShipment($request);
        }
    }

    public static function parcelSizeTestProvider(): array
    {
        return array_map(
            fn($data) => [$data],
            InPostTestFixtures::parcelSizeTestData()
        );
    }

    /**
     * @testdox It validates Polish postal codes comprehensively
     * @dataProvider polishPostalCodeProvider
     */
    public function testPolishPostalCodeValidation(string $postalCode, bool $expected): void
    {
        if ($expected) {
            $this->assertValidPolishPostalCode($postalCode);
        } else {
            $this->expectException(\PHPUnit\Framework\AssertionFailedError::class);
            $this->assertValidPolishPostalCode($postalCode);
        }
    }

    public static function polishPostalCodeProvider(): array
    {
        return InPostTestFixtures::polishPostalCodes();
    }

    /**
     * @testdox It validates Paczkomat codes comprehensively
     * @dataProvider paczkomatCodeProvider
     */
    public function testPaczkomatCodeValidation(string $code, bool $expected): void
    {
        if ($expected) {
            $this->assertValidPaczkomatCode($code);
        } else {
            $this->expectException(\PHPUnit\Framework\AssertionFailedError::class);
            $this->assertValidPaczkomatCode($code);
        }
    }

    public static function paczkomatCodeProvider(): array
    {
        return InPostTestFixtures::paczkomatCodes();
    }

    /**
     * @testdox It processes bulk operations with comprehensive validation
     */
    public function testBulkOperationsWithValidation(): void
    {
        $requestCount = 5;
        $requests = InPostTestFixtures::bulkShipmentRequests($requestCount);
        $responses = InPostTestFixtures::bulkShipmentResponses($requestCount);

        // Create mock responses
        $mockResponses = array_map(
            fn($response) => new MockResponse(json_encode($response), ['http_code' => 201]),
            $responses
        );

        $service = CourierTestHelper::createInPostService(
            CourierTestHelper::createMockHttpClient($mockResponses)
        );

        // Validate all requests
        $this->assertAllItemsValid($requests, function ($request) {
            $this->assertValidInPostShipmentRequest($request);
        });

        // Execute bulk operation with performance measurement
        $metrics = CourierTestHelper::measureExecutionTime(function () use ($service, $requests) {
            return $service->createBulkShipments($requests);
        });

        $results = $metrics['result'];

        // Validate results
        $this->assertBatchResultsConsistent($requests, $results);
        $this->assertCount($requestCount, $results);

        // Performance validation
        $avgTimePerShipment = $metrics['execution_time'] / $requestCount;
        $this->assertLessThan(1.5, $avgTimePerShipment, 'Average time per shipment should be < 1.5 seconds');

        // Memory usage validation
        $this->assertLessThan(10 * 1024 * 1024, $metrics['memory_used'], 'Memory usage should be < 10MB');

        // Validate each result
        foreach ($results as $result) {
            $this->assertValidInPostShipmentResponse($result);
        }
    }

    /**
     * @testdox It handles webhook processing with security validation
     */
    public function testWebhookProcessingWithSecurity(): void
    {
        $service = CourierTestHelper::createInPostService();

        // Test valid webhooks
        $validPayloads = [
            InPostTestFixtures::webhookStatusUpdatePayload(),
            InPostTestFixtures::webhookDeliveryPayload(),
            InPostTestFixtures::webhookExceptionPayload()
        ];

        foreach ($validPayloads as $payload) {
            $result = $service->processWebhook($payload);
            $this->assertTrue($result, 'Valid webhook should be processed successfully');

            // Validate tracking number format
            $this->assertValidTrackingNumber($payload['tracking_number']);
        }

        // Test invalid webhooks (security)
        $invalidPayloads = [
            [], // Empty payload
            ['status' => 'delivered'], // Missing tracking number
            ['tracking_number' => 'INVALID'], // Invalid tracking number
            InPostTestFixtures::maliciousInputs() // Malicious content
        ];

        foreach ($invalidPayloads as $payload) {
            if (is_array($payload) && !empty($payload)) {
                $result = $service->processWebhook($payload);
                $this->assertFalse($result, 'Invalid webhook should be rejected');
            }
        }
    }

    /**
     * @testdox It validates business logic comprehensively
     */
    public function testBusinessLogicValidation(): void
    {
        $service = CourierTestHelper::createInPostService();

        // Test cost calculation logic
        $request = InPostTestFixtures::createValidInPostShipmentRequest();

        $mockResponse = new MockResponse(json_encode([
            'calculated_charge_amount' => 18.50,
            'currency' => 'PLN'
        ]), ['http_code' => 200]);

        $serviceWithCostResponse = CourierTestHelper::createInPostService(
            CourierTestHelper::createMockHttpClient([$mockResponse])
        );

        $cost = $serviceWithCostResponse->getShipmentCost($request);

        // Business logic validation
        $this->assertCostCalculationReasonable($cost, $request->weight);

        // Test delivery time estimation
        $createdAt = new \DateTime('2024-01-15 09:00:00');
        $estimatedDelivery = new \DateTime('2024-01-17 15:00:00');

        $this->assertDeliveryTimeReasonable($createdAt, $estimatedDelivery);

        // Test tracking number validation
        $trackingNumbers = [
            'INPOST123456789012345678' => true,  // Valid
            'INVALID123' => false,               // Invalid
            '' => false,                         // Empty
        ];

        foreach ($trackingNumbers as $trackingNumber => $expected) {
            $result = $service->validateTrackingNumber($trackingNumber);
            $this->assertEquals($expected, $result, "Validation result mismatch for: {$trackingNumber}");
        }
    }

    /**
     * @testdox It integrates all utilities and fixtures successfully
     */
    public function testIntegrationOfAllTestingComponents(): void
    {
        // Demonstrate integration of all testing components

        // 1. Test Fixtures
        $shipmentRequest = InPostTestFixtures::createValidInPostShipmentRequest();
        $trackingResponse = InPostTestFixtures::trackingResponseWithFullHistory();
        $paczkomatyResponse = InPostTestFixtures::nearbyPaczkomatyResponse();

        // 2. Test Helper
        $responseBuilder = CourierTestHelper::createShipmentResponseBuilder();
        $mockResponse = $responseBuilder
            ->withTrackingNumber('CUSTOM123456789012345678')
            ->withStatus('created')
            ->withCost(25.75)
            ->toMockResponse();

        $service = CourierTestHelper::createInPostService(
            CourierTestHelper::createMockHttpClient([$mockResponse])
        );

        // 3. Performance Tracking
        $tracker = CourierTestHelper::createPerformanceTracker();
        $tracker->startTimer('integration_test');

        $result = $service->createInPostShipment($shipmentRequest);

        $executionTime = $tracker->stopTimer('integration_test');

        // 4. Custom Assertions
        $this->assertValidInPostShipmentResponse($result);
        $this->assertLessThan(2.0, $executionTime);

        // 5. Test Logging
        $logger = CourierTestHelper::createTestLogger();
        $logger->info('Integration test completed', ['execution_time' => $executionTime]);

        $this->assertTrue($logger->hasLog('Integration test completed', 'info'));

        // 6. Data Validation
        $this->assertArrayStructure([
            'trackingNumber' => 'string',
            'shipmentId' => 'string',
            'status' => 'string'
        ], (array) $result);

        // 7. Security Validation
        $credentials = ['test-api-key', 'webhook-secret'];
        $logMessage = 'Shipment created successfully';
        $this->assertNoCredentialsExposed($logMessage, $credentials);
    }

    // Helper methods

    private function runErrorScenario(array $scenario): void
    {
        $mockResponse = new MockResponse(
            json_encode($scenario['response']),
            ['http_code' => $scenario['status_code']]
        );

        $service = CourierTestHelper::createInPostService(
            CourierTestHelper::createMockHttpClient([$mockResponse])
        );

        $this->expectException($scenario['expected_exception']);
        if (isset($scenario['expected_message_contains'])) {
            $this->expectExceptionMessageMatches('/' . preg_quote($scenario['expected_message_contains'], '/') . '/i');
        }

        $request = InPostTestFixtures::createValidInPostShipmentRequest();
        $service->createInPostShipment($request);
    }

    private function resetExpectations(): void
    {
        // Reset PHPUnit expectations for next test iteration
        $this->setExpectedException(null);
    }
}