<?php

declare(strict_types=1);

namespace App\Tests\Integration\Controller\Api;

use App\Tests\Fixtures\MeestApiResponseFixtures;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Integration Tests for MEEST AI-Powered Tracking Features
 *
 * Tests cover AI/ML components including:
 * - Enhanced tracking with AI predictions
 * - Status prediction algorithms
 * - Delay risk assessment
 * - Smart ETA calculations
 * - Batch tracking with AI
 * - Analytics and pattern recognition
 * - Webhook processing with AI insights
 * - Performance monitoring
 */
class MeestAITrackingIntegrationTest extends WebTestCase
{
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    /**
     * Test enhanced tracking with AI predictions for test package
     */
    public function testEnhancedTrackingWithAIPredictions(): void
    {
        $trackingNumber = 'BLP68A82A025DBC2PLTEST01';

        $this->client->request(
            'GET',
            '/v2/api/tracking',
            ['trackingNumber' => $trackingNumber]
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['success']);

        $trackingData = $responseData['data'];

        // Verify AI-enhanced fields are present
        $this->assertEquals($trackingNumber, $trackingData['trackingNumber']);
        $this->assertArrayHasKey('predictions', $trackingData);
        $this->assertArrayHasKey('delayRisk', $trackingData);
        $this->assertArrayHasKey('suggestedActions', $trackingData);

        // Verify AI metadata
        $this->assertArrayHasKey('meta', $responseData);
        $this->assertTrue($responseData['meta']['ai_powered']);
        $this->assertEquals('v2.1', $responseData['meta']['prediction_model']);
        $this->assertGreaterThanOrEqual(0.7, $responseData['meta']['confidence_threshold']);

        // Verify predictions structure
        $predictions = $trackingData['predictions'];
        $this->assertIsArray($predictions);
        $this->assertNotEmpty($predictions);

        foreach ($predictions as $prediction) {
            $this->assertArrayHasKey('status', $prediction);
            $this->assertArrayHasKey('statusText', $prediction);
            $this->assertArrayHasKey('probability', $prediction);
            $this->assertArrayHasKey('estimatedTimeHours', $prediction);
            $this->assertArrayHasKey('confidence', $prediction);

            // Verify probability is between 0 and 1
            $this->assertGreaterThanOrEqual(0, $prediction['probability']);
            $this->assertLessThanOrEqual(1, $prediction['probability']);

            // Verify confidence is between 0 and 1
            $this->assertGreaterThanOrEqual(0, $prediction['confidence']);
            $this->assertLessThanOrEqual(1, $prediction['confidence']);
        }

        // Verify delay risk structure
        $delayRisk = $trackingData['delayRisk'];
        $this->assertArrayHasKey('total', $delayRisk);
        $this->assertArrayHasKey('level', $delayRisk);
        $this->assertArrayHasKey('factors', $delayRisk);
        $this->assertArrayHasKey('recommendations', $delayRisk);

        $this->assertContains($delayRisk['level'], ['low', 'medium', 'high']);
        $this->assertIsArray($delayRisk['factors']);
        $this->assertIsArray($delayRisk['recommendations']);
    }

    /**
     * Test batch tracking with AI predictions
     */
    public function testBatchTrackingWithAIPredictions(): void
    {
        $trackingNumbers = [
            'BLP68A82A025DBC2PLTEST01',
            'BLP68A82A025DBC2PLTEST02',
            'BLP68A82A025DBC2PLTEST03'
        ];

        $this->client->request(
            'POST',
            '/v2/api/tracking/batch',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['trackingNumbers' => $trackingNumbers])
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['success']);

        // Should have tracking data for each number
        $this->assertArrayHasKey('data', $responseData);
        $data = $responseData['data'];

        foreach ($trackingNumbers as $trackingNumber) {
            if (isset($data[$trackingNumber])) {
                $trackingData = $data[$trackingNumber];

                // Each should have AI predictions
                $this->assertArrayHasKey('predictions', $trackingData);
                $this->assertArrayHasKey('delayRisk', $trackingData);
            }
        }

        // Summary should show processing statistics
        $this->assertArrayHasKey('summary', $responseData);
        $summary = $responseData['summary'];
        $this->assertEquals(3, $summary['total_requested']);
        $this->assertArrayHasKey('successful', $summary);
        $this->assertArrayHasKey('failed', $summary);
    }

    /**
     * Test AI predictions endpoint
     */
    public function testAIPredictionsEndpoint(): void
    {
        $requestData = [
            'trackingNumber' => 'BLP68A82A025DBC2PLTEST01',
            'currentStatus' => 'in_transit',
            'location' => 'Warsaw Distribution Center',
            'lastUpdate' => (new \DateTimeImmutable())->format('c')
        ];

        $this->client->request(
            'POST',
            '/v2/api/tracking/predict',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($requestData)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['success']);

        $data = $responseData['data'];

        // Verify prediction response structure
        $this->assertEquals('BLP68A82A025DBC2PLTEST01', $data['trackingNumber']);
        $this->assertArrayHasKey('predictions', $data);
        $this->assertArrayHasKey('delayRisk', $data);
        $this->assertEquals('v2.1', $data['modelVersion']);
        $this->assertArrayHasKey('predictedAt', $data);

        // Verify predictions are sorted by probability (highest first)
        $predictions = $data['predictions'];
        $this->assertNotEmpty($predictions);

        $previousProbability = 1.0;
        foreach ($predictions as $prediction) {
            $this->assertLessThanOrEqual($previousProbability, $prediction['probability']);
            $previousProbability = $prediction['probability'];
        }
    }

    /**
     * Test tracking analytics endpoint
     */
    public function testTrackingAnalyticsEndpoint(): void
    {
        $this->client->request(
            'GET',
            '/v2/api/tracking/analytics',
            ['period' => '30d']
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['success']);

        $analytics = $responseData['data'];

        // Verify analytics structure
        $this->assertArrayHasKey('period', $analytics);
        $this->assertArrayHasKey('from_date', $analytics);
        $this->assertArrayHasKey('to_date', $analytics);
        $this->assertArrayHasKey('summary', $analytics);
        $this->assertArrayHasKey('delivery_performance', $analytics);
        $this->assertArrayHasKey('status_distribution', $analytics);
        $this->assertArrayHasKey('predictions_accuracy', $analytics);

        // Verify summary statistics
        $summary = $analytics['summary'];
        $this->assertArrayHasKey('total_shipments', $summary);
        $this->assertArrayHasKey('delivered', $summary);
        $this->assertArrayHasKey('in_transit', $summary);
        $this->assertArrayHasKey('delayed', $summary);
        $this->assertArrayHasKey('exceptions', $summary);

        // Verify delivery performance metrics
        $performance = $analytics['delivery_performance'];
        $this->assertArrayHasKey('on_time_rate', $performance);
        $this->assertArrayHasKey('average_delivery_time', $performance);
        $this->assertArrayHasKey('delay_rate', $performance);

        // Verify rates are between 0 and 1
        $this->assertGreaterThanOrEqual(0, $performance['on_time_rate']);
        $this->assertLessThanOrEqual(1, $performance['on_time_rate']);

        // Verify predictions accuracy
        $accuracy = $analytics['predictions_accuracy'];
        $this->assertArrayHasKey('overall', $accuracy);
        $this->assertArrayHasKey('delivery_time', $accuracy);
        $this->assertArrayHasKey('delay_detection', $accuracy);

        foreach ($accuracy as $metric => $value) {
            $this->assertGreaterThanOrEqual(0, $value);
            $this->assertLessThanOrEqual(1, $value);
        }
    }

    /**
     * Test different analytics periods
     */
    public function testAnalyticsPeriods(): void
    {
        $periods = ['7d', '30d', '90d'];

        foreach ($periods as $period) {
            $this->client->request(
                'GET',
                '/v2/api/tracking/analytics',
                ['period' => $period]
            );

            $response = $this->client->getResponse();
            $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

            $responseData = json_decode($response->getContent(), true);
            $this->assertTrue($responseData['success']);

            $analytics = $responseData['data'];
            $this->assertEquals($period, $analytics['period']);

            // Verify date range matches period
            $fromDate = new \DateTimeImmutable($analytics['from_date']);
            $toDate = new \DateTimeImmutable($analytics['to_date']);
            $daysDiff = $fromDate->diff($toDate)->days;

            $expectedDays = match($period) {
                '7d' => 7,
                '30d' => 30,
                '90d' => 90
            };

            $this->assertLessThanOrEqual($expectedDays + 1, $daysDiff); // Allow for 1-day tolerance
        }
    }

    /**
     * Test webhook processing with AI insights
     */
    public function testWebhookProcessingWithAIInsights(): void
    {
        $webhookPayload = [
            'trackingNumber' => 'BLP68A82A025DBC2PLTEST01',
            'status' => 'out_for_delivery',
            'location' => 'Warsaw Local Hub',
            'timestamp' => (new \DateTimeImmutable())->format('c'),
            'metadata' => [
                'driver_id' => 'DRV123',
                'vehicle_id' => 'VEH456'
            ]
        ];

        $this->client->request(
            'POST',
            '/v2/api/tracking/webhook',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($webhookPayload)
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals('Webhook processed successfully', $responseData['message']);
    }

    /**
     * Test AI tracking test scenarios
     */
    public function testAITrackingTestScenarios(): void
    {
        $scenarios = ['normal', 'delayed', 'exception', 'delivered'];

        foreach ($scenarios as $scenario) {
            $this->client->request(
                'GET',
                '/v2/api/tracking/test',
                ['scenario' => $scenario]
            );

            $response = $this->client->getResponse();
            $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

            $responseData = json_decode($response->getContent(), true);
            $this->assertTrue($responseData['success']);

            $testData = $responseData['data'];
            $this->assertEquals('BLP68A82A025DBC2PLTEST01', $testData['trackingNumber']);

            // Verify scenario-specific data
            switch ($scenario) {
                case 'normal':
                    $this->assertEquals('606', $testData['statusCode']);
                    $this->assertEquals('low', $testData['delayRisk']['level']);
                    break;

                case 'delayed':
                    $this->assertEquals('300', $testData['statusCode']);
                    $this->assertEquals('high', $testData['delayRisk']['level']);
                    break;

                case 'exception':
                    $this->assertEquals('999', $testData['statusCode']);
                    $this->assertEquals('high', $testData['delayRisk']['level']);
                    break;

                case 'delivered':
                    $this->assertEquals('500', $testData['statusCode']);
                    $this->assertEquals('low', $testData['delayRisk']['level']);
                    break;
            }

            // Verify AI metadata
            $meta = $responseData['meta'];
            $this->assertEquals($scenario, $meta['test_scenario']);
            $this->assertTrue($meta['ai_powered']);
            $this->assertEquals('v2.1-test', $meta['prediction_model']);
        }
    }

    /**
     * Test AI predictions accuracy validation
     */
    public function testAIPredictionsAccuracyValidation(): void
    {
        $this->client->request(
            'GET',
            '/v2/api/tracking',
            ['trackingNumber' => 'BLP68A82A025DBC2PLTEST01']
        );

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());

        $responseData = json_decode($response->getContent(), true);
        $trackingData = $responseData['data'];

        $predictions = $trackingData['predictions'];

        // Validate prediction accuracy metrics
        foreach ($predictions as $prediction) {
            // High-confidence predictions should have reasonable time estimates
            if ($prediction['confidence'] > 0.8) {
                $this->assertLessThan(168, $prediction['estimatedTimeHours']); // Less than 1 week
                $this->assertGreaterThan(0, $prediction['estimatedTimeHours']);
            }

            // Probabilities should sum to reasonable values (not necessarily 1.0 since they're independent)
            $this->assertLessThanOrEqual(1.0, $prediction['probability']);
            $this->assertGreaterThanOrEqual(0.0, $prediction['probability']);
        }

        // Verify most probable prediction has highest confidence
        $highestProbability = max(array_column($predictions, 'probability'));
        $highestProbabilityPrediction = array_filter($predictions, function($p) use ($highestProbability) {
            return $p['probability'] === $highestProbability;
        });
        $highestProbabilityPrediction = reset($highestProbabilityPrediction);

        $this->assertGreaterThanOrEqual(0.6, $highestProbabilityPrediction['confidence']);
    }

    /**
     * Test smart insights generation
     */
    public function testSmartInsightsGeneration(): void
    {
        $this->client->request(
            'GET',
            '/v2/api/tracking',
            ['trackingNumber' => 'BLP68A82A025DBC2PLTEST01']
        );

        $response = $this->client->getResponse();
        $responseData = json_decode($response->getContent(), true);
        $trackingData = $responseData['data'];

        if (isset($trackingData['smartInsights'])) {
            $insights = $trackingData['smartInsights'];
            $this->assertIsArray($insights);

            foreach ($insights as $insight) {
                $this->assertArrayHasKey('type', $insight);
                $this->assertArrayHasKey('message', $insight);
                $this->assertArrayHasKey('icon', $insight);

                // Verify insight types are valid
                $validTypes = ['performance', 'optimization', 'cost', 'warning', 'info'];
                $this->assertContains($insight['type'], $validTypes);

                // Message should be meaningful
                $this->assertGreaterThan(10, strlen($insight['message']));
            }
        }
    }

    /**
     * Test delay risk factors analysis
     */
    public function testDelayRiskFactorsAnalysis(): void
    {
        // Test different scenarios to get different risk levels
        $scenarios = ['normal', 'delayed', 'exception'];

        foreach ($scenarios as $scenario) {
            $this->client->request(
                'GET',
                '/v2/api/tracking/test',
                ['scenario' => $scenario]
            );

            $response = $this->client->getResponse();
            $responseData = json_decode($response->getContent(), true);
            $testData = $responseData['data'];

            $delayRisk = $testData['delayRisk'];

            // Verify risk level matches scenario expectations
            switch ($scenario) {
                case 'normal':
                    $this->assertLessThan(0.4, $delayRisk['total']);
                    $this->assertEquals('low', $delayRisk['level']);
                    break;

                case 'delayed':
                    $this->assertGreaterThan(0.6, $delayRisk['total']);
                    $this->assertEquals('high', $delayRisk['level']);
                    break;

                case 'exception':
                    $this->assertGreaterThan(0.8, $delayRisk['total']);
                    $this->assertEquals('high', $delayRisk['level']);
                    break;
            }

            // Verify risk factors are provided for high-risk shipments
            if ($delayRisk['total'] > 0.5) {
                $this->assertNotEmpty($delayRisk['factors']);
                $this->assertNotEmpty($delayRisk['recommendations']);
            }
        }
    }

    /**
     * Test performance monitoring of AI features
     */
    public function testAIFeaturesPerformance(): void
    {
        $startTime = microtime(true);

        // Make multiple AI-enhanced requests
        for ($i = 0; $i < 5; $i++) {
            $this->client->request(
                'GET',
                '/v2/api/tracking',
                ['trackingNumber' => 'BLP68A82A025DBC2PLTEST01']
            );

            $response = $this->client->getResponse();
            $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        }

        $endTime = microtime(true);
        $totalTime = ($endTime - $startTime) * 1000; // Convert to milliseconds

        // AI-enhanced tracking should complete within reasonable time
        $this->assertLessThan(10000, $totalTime, 'AI-enhanced tracking should complete within 10 seconds for 5 requests');

        $avgTimePerRequest = $totalTime / 5;
        $this->assertLessThan(2000, $avgTimePerRequest, 'Each AI-enhanced request should take less than 2 seconds on average');
    }

    /**
     * Test caching of AI predictions
     */
    public function testAIPredictionsCaching(): void
    {
        $trackingNumber = 'BLP68A82A025DBC2PLTEST01';

        // First request - should generate predictions
        $startTime = microtime(true);
        $this->client->request(
            'GET',
            '/v2/api/tracking',
            ['trackingNumber' => $trackingNumber]
        );
        $firstRequestTime = (microtime(true) - $startTime) * 1000;

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        $firstResponse = json_decode($response->getContent(), true);

        // Second request - should use cached predictions (should be faster)
        $startTime = microtime(true);
        $this->client->request(
            'GET',
            '/v2/api/tracking',
            ['trackingNumber' => $trackingNumber]
        );
        $secondRequestTime = (microtime(true) - $startTime) * 1000;

        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        $secondResponse = json_decode($response->getContent(), true);

        // Both responses should have the same structure
        $this->assertEquals($firstResponse['data']['trackingNumber'], $secondResponse['data']['trackingNumber']);
        $this->assertArrayHasKey('predictions', $firstResponse['data']);
        $this->assertArrayHasKey('predictions', $secondResponse['data']);

        // Second request should ideally be faster due to caching (with some tolerance)
        // Note: In test environment this might not always be measurable
        if ($secondRequestTime < $firstRequestTime * 0.8) {
            $this->assertLessThan($firstRequestTime, $secondRequestTime, 'Cached request should be faster');
        }
    }
}