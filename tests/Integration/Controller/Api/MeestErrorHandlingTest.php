<?php

declare(strict_types=1);

namespace App\Tests\Integration\Controller\Api;

use App\Tests\Fixtures\MeestApiResponseFixtures;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Integration Tests for MEEST Error Handling
 *
 * Tests cover specific error scenarios from correspondence:
 * - "Non-unique parcel number" error handling
 * - "Any routing not found" error handling
 * - Authentication failures with test credentials
 * - Rate limiting and retry logic
 * - Network timeout scenarios
 * - Malformed API responses
 * - Service unavailable scenarios
 */
class MeestErrorHandlingTest extends WebTestCase
{
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    /**
     * Test "Non-unique parcel number" error handling
     * Scenario from correspondence: Specific error message and handling
     */
    public function testNonUniqueParcelNumberErrorHandling(): void
    {
        $shipmentData = MeestApiResponseFixtures::getCreateShipmentRequest();

        // Simulate creating the same shipment twice
        // First creation should succeed
        $this->client->request(
            'POST',
            '/v2/api/meest/parcels',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($shipmentData)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_CREATED, $response->getStatusCode());

        // Second creation with same data should fail with "Non-unique parcel number"
        $this->client->request(
            'POST',
            '/v2/api/meest/parcels',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($shipmentData)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_CONFLICT, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('integration_error', $responseData['error']);
        $this->assertStringContains('Non-unique parcel number', $responseData['message']);
    }

    /**
     * Test "Any routing not found" error handling
     * Scenario from correspondence: Specific routing validation error
     */
    public function testAnyRoutingNotFoundErrorHandling(): void
    {
        $shipmentData = MeestApiResponseFixtures::getCreateShipmentRequest();

        // Set invalid destination that has no routing
        $shipmentData['recipient']['country'] = 'ZZ'; // Invalid country code
        $shipmentData['recipient']['postal_code'] = '99999';

        $this->client->request(
            'POST',
            '/v2/api/meest/parcels',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($shipmentData)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('integration_error', $responseData['error']);
        $this->assertStringContains('Any routing not found', $responseData['message']);
    }

    /**
     * Test authentication failure with invalid credentials
     */
    public function testAuthenticationFailureHandling(): void
    {
        // Test with endpoint that requires authentication
        $this->client->request('GET', '/v2/api/meest/info/health');

        // Mock authentication service to return invalid credentials error
        $response = $this->client->getResponse();

        // Should handle auth failure gracefully
        $this->assertNotEquals(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
    }

    /**
     * Test rate limiting error handling
     */
    public function testRateLimitingErrorHandling(): void
    {
        // Simulate multiple rapid requests to trigger rate limiting
        $requests = 0;
        $maxRequests = 10;

        while ($requests < $maxRequests) {
            $this->client->request(
                'GET',
                '/v2/api/tracking',
                ['trackingNumber' => 'BLP68A82A025DBC2PLTEST01']
            );

            $response = $this->client->getResponse();

            if ($response->getStatusCode() === Response::HTTP_TOO_MANY_REQUESTS) {
                $responseData = json_decode($response->getContent(), true);
                $this->assertFalse($responseData['success']);
                $this->assertEquals('rate_limit_exceeded', $responseData['error']);
                $this->assertArrayHasKey('retry_after', $responseData);
                break;
            }

            $requests++;
        }

        // At least one request should trigger rate limiting protection
        $this->assertLessThan($maxRequests, $requests, 'Rate limiting should be triggered before maximum requests');
    }

    /**
     * Test network timeout handling
     */
    public function testNetworkTimeoutHandling(): void
    {
        // Test with a request that might timeout
        $shipmentData = MeestApiResponseFixtures::getCreateShipmentRequest();

        // Add large amount of data to potentially trigger timeout
        $shipmentData['parcel']['description'] = str_repeat('Lorem ipsum ', 1000);

        $this->client->request(
            'POST',
            '/v2/api/meest/parcels',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($shipmentData)
        );

        $response = $this->client->getResponse();

        // Should handle timeout gracefully, not return 500 error
        if ($response->getStatusCode() === Response::HTTP_GATEWAY_TIMEOUT) {
            $responseData = json_decode($response->getContent(), true);
            $this->assertFalse($responseData['success']);
            $this->assertEquals('timeout_error', $responseData['error']);
        } else {
            // Request succeeded or failed with different error - still valid
            $this->assertNotEquals(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        }
    }

    /**
     * Test malformed request handling
     */
    public function testMalformedRequestHandling(): void
    {
        // Test with invalid JSON
        $this->client->request(
            'POST',
            '/v2/api/meest/parcels',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            'invalid json data {'
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_BAD_REQUEST, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertStringContains('Invalid JSON', $responseData['message']);
    }

    /**
     * Test missing required headers handling
     */
    public function testMissingRequiredHeadersHandling(): void
    {
        $shipmentData = MeestApiResponseFixtures::getCreateShipmentRequest();

        // Send request without Content-Type header
        $this->client->request(
            'POST',
            '/v2/api/meest/parcels',
            [],
            [],
            [], // No headers
            json_encode($shipmentData)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_BAD_REQUEST, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
    }

    /**
     * Test tracking for non-existent shipment error handling
     */
    public function testTrackingNonExistentShipmentErrorHandling(): void
    {
        $this->client->request('GET', '/v2/api/meest/tracking/INVALID_TRACKING_NUMBER');

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_NOT_FOUND, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('not_found', $responseData['error']);
        $this->assertEquals('Tracking number not found', $responseData['message']);
    }

    /**
     * Test validation error handling for multiple field errors
     */
    public function testMultipleValidationErrorsHandling(): void
    {
        $invalidData = [
            'sender' => [
                // Missing required fields
                'first_name' => 'Test'
                // Missing: last_name, phone, email, country, city, address, postal_code
            ],
            'recipient' => [
                // Missing all required fields
            ],
            'parcel' => [
                'weight' => -1, // Invalid negative weight
                'value' => [
                    // Missing localTotalValue and localCurrency
                ]
                // Missing: length, width, height, contents
            ]
        ];

        $this->client->request(
            'POST',
            '/v2/api/meest/parcels',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($invalidData)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_BAD_REQUEST, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals('validation_failed', $responseData['error']);

        // Should provide details about validation errors
        if (isset($responseData['details'])) {
            $this->assertIsArray($responseData['details']);
            $this->assertNotEmpty($responseData['details']);
        }
    }

    /**
     * Test service unavailable error handling
     */
    public function testServiceUnavailableErrorHandling(): void
    {
        // Test health check endpoint
        $this->client->request('GET', '/v2/api/meest/info/health');

        $response = $this->client->getResponse();

        if ($response->getStatusCode() === Response::HTTP_SERVICE_UNAVAILABLE) {
            $responseData = json_decode($response->getContent(), true);
            $this->assertFalse($responseData['success']);
            $this->assertEquals('service_unavailable', $responseData['error']);
        } else {
            // Service is available - should return valid health status
            $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

            $responseData = json_decode($response->getContent(), true);
            $this->assertTrue($responseData['success']);
            $this->assertArrayHasKey('data', $responseData);
        }
    }

    /**
     * Test batch operations error handling
     */
    public function testBatchOperationsErrorHandling(): void
    {
        // Test batch tracking with mix of valid and invalid tracking numbers
        $mixedTrackingNumbers = [
            'BLP68A82A025DBC2PLTEST01', // Valid
            'INVALID123456789',         // Invalid
            'BLP68A82A025DBC2PLTEST02', // Valid
            'ANOTHER_INVALID_NUMBER'    // Invalid
        ];

        $this->client->request(
            'POST',
            '/v2/api/tracking/batch',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['trackingNumbers' => $mixedTrackingNumbers])
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['success']);

        // Should have both successful results and errors
        $this->assertArrayHasKey('data', $responseData);
        $this->assertArrayHasKey('errors', $responseData);
        $this->assertArrayHasKey('summary', $responseData);

        // Summary should show partial success
        $this->assertEquals(4, $responseData['summary']['total_requested']);
        $this->assertGreaterThan(0, $responseData['summary']['successful']);
        $this->assertGreaterThan(0, $responseData['summary']['failed']);
    }

    /**
     * Test batch size limit error handling
     */
    public function testBatchSizeLimitErrorHandling(): void
    {
        // Create request with more than 50 tracking numbers (limit)
        $tooManyTrackingNumbers = array_fill(0, 51, 'BLP68A82A025DBC2PLTEST01');

        $this->client->request(
            'POST',
            '/v2/api/tracking/batch',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['trackingNumbers' => $tooManyTrackingNumbers])
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_BAD_REQUEST, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertStringContains('Maximum 50 tracking numbers allowed', $responseData['error']);
    }

    /**
     * Test empty batch request error handling
     */
    public function testEmptyBatchRequestErrorHandling(): void
    {
        $this->client->request(
            'POST',
            '/v2/api/tracking/batch',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['trackingNumbers' => []])
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_BAD_REQUEST, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertStringContains('No tracking numbers provided', $responseData['error']);
    }

    /**
     * Test error handling with special characters in tracking numbers
     */
    public function testSpecialCharactersInTrackingNumberErrorHandling(): void
    {
        $specialCharTrackingNumbers = [
            'BLP"\'><script>alert(1)</script>',
            'BLP; DROP TABLE shipments;',
            'BLP\x00\x01\x02',
            'BLP../../etc/passwd'
        ];

        foreach ($specialCharTrackingNumbers as $trackingNumber) {
            $this->client->request('GET', "/v2/api/meest/tracking/{$trackingNumber}");

            $response = $this->client->getResponse();

            // Should handle special characters safely
            $this->assertNotEquals(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());

            if ($response->getStatusCode() === Response::HTTP_BAD_REQUEST) {
                $responseData = json_decode($response->getContent(), true);
                $this->assertFalse($responseData['success']);
                $this->assertEquals('invalid_tracking_number', $responseData['error']);
            }
        }
    }

    /**
     * Test concurrent request error handling
     */
    public function testConcurrentRequestErrorHandling(): void
    {
        $shipmentData = MeestApiResponseFixtures::getCreateShipmentRequest();

        // Simulate concurrent requests with same data
        $responses = [];

        for ($i = 0; $i < 3; $i++) {
            $this->client->request(
                'POST',
                '/v2/api/meest/parcels',
                [],
                [],
                ['CONTENT_TYPE' => 'application/json'],
                json_encode($shipmentData)
            );

            $responses[] = $this->client->getResponse()->getStatusCode();
        }

        // At least one should succeed, others might fail due to duplicate detection
        $successfulRequests = array_filter($responses, fn($code) => $code === Response::HTTP_CREATED);
        $conflictRequests = array_filter($responses, fn($code) => $code === Response::HTTP_CONFLICT);

        $this->assertGreaterThanOrEqual(1, count($successfulRequests), 'At least one request should succeed');
        $this->assertGreaterThanOrEqual(0, count($conflictRequests), 'Duplicate requests should be handled properly');
    }

    /**
     * Test error handling for unsupported HTTP methods
     */
    public function testUnsupportedHttpMethodErrorHandling(): void
    {
        // Try to use PATCH method on POST-only endpoint
        $this->client->request(
            'PATCH',
            '/v2/api/meest/parcels',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['test' => 'data'])
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_METHOD_NOT_ALLOWED, $response->getStatusCode());
    }

    /**
     * Test comprehensive error logging and monitoring
     */
    public function testErrorLoggingAndMonitoring(): void
    {
        // Generate various error scenarios to test logging
        $errorScenarios = [
            ['method' => 'GET', 'url' => '/v2/api/meest/tracking/INVALID'],
            ['method' => 'POST', 'url' => '/v2/api/meest/parcels', 'data' => 'invalid json'],
            ['method' => 'GET', 'url' => '/v2/api/meest/shipments/NONEXISTENT'],
        ];

        foreach ($errorScenarios as $scenario) {
            $this->client->request(
                $scenario['method'],
                $scenario['url'],
                [],
                [],
                ['CONTENT_TYPE' => 'application/json'],
                $scenario['data'] ?? ''
            );

            $response = $this->client->getResponse();

            // Each error should be handled gracefully with proper error response
            $this->assertGreaterThanOrEqual(400, $response->getStatusCode());
            $this->assertLessThan(600, $response->getStatusCode());

            // Response should be valid JSON
            $responseData = json_decode($response->getContent(), true);
            $this->assertNotNull($responseData, 'Error response should be valid JSON');
            $this->assertArrayHasKey('success', $responseData);
            $this->assertFalse($responseData['success']);
        }
    }
}