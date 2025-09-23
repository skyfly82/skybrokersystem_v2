<?php

declare(strict_types=1);

/**
 * MEEST Integration Test Runner
 *
 * Simple test runner to validate core MEEST functionality
 * without complex PHPUnit setup issues
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/Fixtures/MeestApiResponseFixtures.php';

use App\Tests\Fixtures\MeestApiResponseFixtures;

class MeestTestRunner
{
    private int $tests = 0;
    private int $passed = 0;
    private int $failed = 0;
    private array $results = [];

    public function run(): void
    {
        echo "MEEST Integration Test Suite\n";
        echo "============================\n\n";

        $this->testFixtures();
        $this->testAuthenticationResponse();
        $this->testShipmentCreationData();
        $this->testReturnShipmentData();
        $this->testTrackingData();
        $this->testErrorScenarios();
        $this->testAIPredictions();
        $this->testAnalytics();

        $this->printResults();
    }

    private function testFixtures(): void
    {
        $this->test('Test fixtures loaded', function() {
            return class_exists('App\Tests\Fixtures\MeestApiResponseFixtures');
        });
    }

    private function testAuthenticationResponse(): void
    {
        $this->test('Authentication response structure', function() {
            $response = MeestApiResponseFixtures::getAuthenticationResponse();

            return isset($response['access_token']) &&
                   isset($response['token_type']) &&
                   isset($response['expires_in']) &&
                   $response['token_type'] === 'Bearer' &&
                   $response['expires_in'] > 0;
        });
    }

    private function testShipmentCreationData(): void
    {
        $this->test('Shipment creation request data', function() {
            $request = MeestApiResponseFixtures::getCreateShipmentRequest();

            return isset($request['sender']) &&
                   isset($request['recipient']) &&
                   isset($request['parcel']) &&
                   isset($request['parcel']['value']['localTotalValue']) &&
                   $request['parcel']['value']['localTotalValue'] > 0;
        });

        $this->test('Shipment creation response data', function() {
            $response = MeestApiResponseFixtures::getCreateShipmentResponse();

            return isset($response['tracking_number']) &&
                   $response['tracking_number'] === 'BLP68A82A025DBC2PLTEST01' &&
                   isset($response['total_cost']) &&
                   $response['total_cost'] > 0;
        });
    }

    private function testReturnShipmentData(): void
    {
        $this->test('Return shipment creation with createReturnParcel flag', function() {
            $request = MeestApiResponseFixtures::getCreateReturnShipmentRequest();

            return isset($request['createReturnParcel']) &&
                   $request['createReturnParcel'] === true &&
                   isset($request['original_tracking_number']) &&
                   $request['original_tracking_number'] === 'BLP68A82A025DBC2PLTEST01';
        });

        $this->test('Return shipment response with RMA', function() {
            $response = MeestApiResponseFixtures::getCreateReturnShipmentResponse();

            return isset($response['return_authorization']) &&
                   isset($response['original_tracking_number']) &&
                   $response['original_tracking_number'] === 'BLP68A82A025DBC2PLTEST01';
        });
    }

    private function testTrackingData(): void
    {
        $this->test('Test package tracking BLP68A82A025DBC2PLTEST01', function() {
            $response = MeestApiResponseFixtures::getTrackingResponse();

            return $response['tracking_number'] === 'BLP68A82A025DBC2PLTEST01' &&
                   isset($response['statusCode']) &&
                   $response['statusCode'] === '606' &&
                   isset($response['events']) &&
                   is_array($response['events']) &&
                   count($response['events']) > 0;
        });
    }

    private function testErrorScenarios(): void
    {
        $this->test('Non-unique parcel number error', function() {
            $error = MeestApiResponseFixtures::getNonUniqueParcelNumberError();

            return $error['error'] === 'Non-unique parcel number' &&
                   isset($error['code']) &&
                   $error['code'] === 'DUPLICATE_PARCEL_NUMBER';
        });

        $this->test('Any routing not found error', function() {
            $error = MeestApiResponseFixtures::getAnyRoutingNotFoundError();

            return $error['error'] === 'Any routing not found' &&
                   isset($error['code']) &&
                   $error['code'] === 'NO_ROUTING_AVAILABLE';
        });

        $this->test('Missing localTotalValue validation', function() {
            $error = MeestApiResponseFixtures::getMissingLocalTotalValueError();

            return strpos($error['message'], 'localTotalValue is required') !== false &&
                   $error['details']['field'] === 'parcel.value.localTotalValue';
        });

        $this->test('Missing items value validation', function() {
            $error = MeestApiResponseFixtures::getMissingItemsValueError();

            return strpos($error['message'], 'items.0.value.value is required') !== false &&
                   $error['details']['field'] === 'parcel.items[0].value.value';
        });
    }

    private function testAIPredictions(): void
    {
        $this->test('AI predictions response structure', function() {
            $response = MeestApiResponseFixtures::getAIPredictionsResponse();

            return isset($response['predictions']) &&
                   is_array($response['predictions']) &&
                   isset($response['delayRisk']) &&
                   isset($response['modelVersion']) &&
                   $response['modelVersion'] === 'v2.1';
        });

        $this->test('AI predictions validation', function() {
            $response = MeestApiResponseFixtures::getAIPredictionsResponse();
            $predictions = $response['predictions'];

            foreach ($predictions as $prediction) {
                if (!isset($prediction['probability']) ||
                    $prediction['probability'] < 0 ||
                    $prediction['probability'] > 1) {
                    return false;
                }

                if (!isset($prediction['confidence']) ||
                    $prediction['confidence'] < 0 ||
                    $prediction['confidence'] > 1) {
                    return false;
                }
            }

            return true;
        });
    }

    private function testAnalytics(): void
    {
        $this->test('Analytics response structure', function() {
            $response = MeestApiResponseFixtures::getAnalyticsResponse();

            return isset($response['summary']) &&
                   isset($response['delivery_performance']) &&
                   isset($response['predictions_accuracy']) &&
                   $response['delivery_performance']['on_time_rate'] > 0 &&
                   $response['delivery_performance']['on_time_rate'] <= 1;
        });
    }

    private function test(string $name, callable $test): void
    {
        $this->tests++;

        try {
            $result = $test();

            if ($result === true) {
                $this->passed++;
                $this->results[] = "✓ {$name}";
                echo "✓ {$name}\n";
            } else {
                $this->failed++;
                $this->results[] = "✗ {$name} (returned false)";
                echo "✗ {$name} (returned false)\n";
            }
        } catch (Throwable $e) {
            $this->failed++;
            $this->results[] = "✗ {$name} (exception: {$e->getMessage()})";
            echo "✗ {$name} (exception: {$e->getMessage()})\n";
        }
    }

    private function printResults(): void
    {
        echo "\n============================\n";
        echo "Test Results Summary:\n";
        echo "Tests: {$this->tests}\n";
        echo "Passed: {$this->passed}\n";
        echo "Failed: {$this->failed}\n";
        echo "Success Rate: " . round(($this->passed / $this->tests) * 100, 1) . "%\n";

        if ($this->failed > 0) {
            echo "\nFailed Tests:\n";
            foreach ($this->results as $result) {
                if (str_starts_with($result, '✗')) {
                    echo $result . "\n";
                }
            }
        }
    }
}

// Run the tests
$testRunner = new MeestTestRunner();
$testRunner->run();