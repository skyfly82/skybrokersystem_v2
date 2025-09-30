<?php

declare(strict_types=1);

namespace App\Tests\Utils;

use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Domain\Courier\InPost\DTO\InPostShipmentRequestDTO;
use App\Domain\Courier\InPost\DTO\InPostShipmentResponseDTO;
use App\Domain\Courier\InPost\DTO\LockerDetailsDTO;
use PHPUnit\Framework\Assert;

/**
 * Custom Assertions for Courier Service Testing
 *
 * Provides domain-specific assertions that make tests more readable and maintainable:
 * - Shipment data validation assertions
 * - Tracking data consistency checks
 * - API response format validation
 * - Performance threshold assertions
 * - Security validation assertions
 * - Data integrity checks
 * - Business logic validation
 */
trait CourierTestAssertions
{
    // Shipment Assertions

    public static function assertValidShipmentRequest(ShipmentRequestDTO $request, string $message = ''): void
    {
        Assert::assertNotEmpty($request->senderName, $message ?: 'Sender name should not be empty');
        Assert::assertNotEmpty($request->senderEmail, $message ?: 'Sender email should not be empty');
        Assert::assertNotEmpty($request->senderAddress, $message ?: 'Sender address should not be empty');
        Assert::assertNotEmpty($request->recipientName, $message ?: 'Recipient name should not be empty');
        Assert::assertNotEmpty($request->recipientEmail, $message ?: 'Recipient email should not be empty');
        Assert::assertNotEmpty($request->recipientAddress, $message ?: 'Recipient address should not be empty');

        Assert::assertGreaterThan(0, $request->weight, 'Weight must be positive');
        Assert::assertLessThanOrEqual(25, $request->weight, 'Weight must not exceed 25kg');

        Assert::assertTrue(
            filter_var($request->senderEmail, FILTER_VALIDATE_EMAIL) !== false,
            'Sender email must be valid'
        );
        Assert::assertTrue(
            filter_var($request->recipientEmail, FILTER_VALIDATE_EMAIL) !== false,
            'Recipient email must be valid'
        );
    }

    public static function assertValidInPostShipmentRequest(InPostShipmentRequestDTO $request, string $message = ''): void
    {
        // Basic validation
        Assert::assertValidShipmentRequest($request, $message);

        // InPost-specific validation
        Assert::assertValidPolishPostalCode($request->senderPostalCode, 'Sender postal code must be valid Polish format');
        Assert::assertValidPolishPostalCode($request->recipientPostalCode, 'Recipient postal code must be valid Polish format');

        if ($request->recipientPhone) {
            Assert::assertValidPolishPhoneNumber($request->recipientPhone, 'Recipient phone must be valid Polish format');
        }

        if ($request->targetPaczkomat) {
            Assert::assertValidPaczkomatCode($request->targetPaczkomat, 'Paczkomat code must be valid format');
        }

        // Dimension validation
        if ($request->length && $request->width && $request->height) {
            Assert::assertParcelDimensionsValid($request->length, $request->width, $request->height, $request->parcelSize);
        }
    }

    public static function assertValidShipmentResponse(ShipmentResponseDTO $response, string $message = ''): void
    {
        Assert::assertNotEmpty($response->trackingNumber, $message ?: 'Tracking number should not be empty');
        Assert::assertNotEmpty($response->shipmentId, $message ?: 'Shipment ID should not be empty');
        Assert::assertNotEmpty($response->status, $message ?: 'Status should not be empty');

        if ($response->totalCost !== null) {
            Assert::assertGreaterThan(0, $response->totalCost, 'Total cost must be positive when provided');
        }

        Assert::assertValidTrackingNumber($response->trackingNumber);
    }

    public static function assertValidInPostShipmentResponse(InPostShipmentResponseDTO $response, string $message = ''): void
    {
        Assert::assertValidShipmentResponse($response, $message);

        // InPost-specific validation
        Assert::assertMatchesRegularExpression(
            '/^INPOST[A-Z0-9]{18}$/',
            $response->trackingNumber,
            'InPost tracking number should match expected format'
        );

        if ($response->paczkomatCode) {
            Assert::assertValidPaczkomatCode($response->paczkomatCode, 'Paczkomat code in response must be valid');
        }

        if ($response->parcelDimensions) {
            $dims = $response->parcelDimensions;
            Assert::assertArrayHasKey('width', $dims);
            Assert::assertArrayHasKey('height', $dims);
            Assert::assertArrayHasKey('length', $dims);
            Assert::assertArrayHasKey('weight', $dims);

            Assert::assertGreaterThan(0, $dims['width'], 'Parcel width must be positive');
            Assert::assertGreaterThan(0, $dims['height'], 'Parcel height must be positive');
            Assert::assertGreaterThan(0, $dims['length'], 'Parcel length must be positive');
            Assert::assertGreaterThan(0, $dims['weight'], 'Parcel weight must be positive');
        }
    }

    // Tracking Assertions

    public static function assertValidTrackingDetails(TrackingDetailsDTO $tracking, string $message = ''): void
    {
        Assert::assertNotEmpty($tracking->trackingNumber, $message ?: 'Tracking number should not be empty');
        Assert::assertNotEmpty($tracking->status, $message ?: 'Status should not be empty');
        Assert::assertNotEmpty($tracking->statusDescription, $message ?: 'Status description should not be empty');

        Assert::assertValidTrackingNumber($tracking->trackingNumber);

        if ($tracking->events) {
            Assert::assertIsArray($tracking->events, 'Events should be an array');
            Assert::assertNotEmpty($tracking->events, 'Events array should not be empty');

            foreach ($tracking->events as $event) {
                Assert::assertTrackingEventValid($event);
            }
        }

        if ($tracking->deliveredAt && $tracking->estimatedDelivery) {
            Assert::assertLessThanOrEqual(
                $tracking->estimatedDelivery->getTimestamp(),
                $tracking->deliveredAt->getTimestamp(),
                'Delivery should not be later than estimated delivery'
            );
        }
    }

    public static function assertTrackingEventValid(array $event): void
    {
        Assert::assertArrayHasKey('date', $event, 'Event must have date');
        Assert::assertArrayHasKey('status', $event, 'Event must have status');

        if (isset($event['date'])) {
            Assert::assertNotEmpty($event['date'], 'Event date should not be empty');
        }

        if (isset($event['status'])) {
            Assert::assertNotEmpty($event['status'], 'Event status should not be empty');
        }
    }

    public static function assertTrackingEventsChronological(array $events): void
    {
        if (count($events) < 2) {
            return; // Can't check chronology with less than 2 events
        }

        $previousTimestamp = null;
        foreach ($events as $event) {
            if (isset($event['date'])) {
                $timestamp = strtotime($event['date']);
                if ($previousTimestamp !== null) {
                    Assert::assertGreaterThanOrEqual(
                        $previousTimestamp,
                        $timestamp,
                        'Events should be in chronological order (newest first)'
                    );
                }
                $previousTimestamp = $timestamp;
            }
        }
    }

    // Location Assertions

    public static function assertValidLockerDetails(LockerDetailsDTO $locker, string $message = ''): void
    {
        Assert::assertNotEmpty($locker->name, $message ?: 'Locker name should not be empty');
        Assert::assertValidPaczkomatCode($locker->name, 'Locker name should be valid Paczkomat code');

        if ($locker->latitude && $locker->longitude) {
            Assert::assertCoordinatesValid($locker->latitude, $locker->longitude);
        }

        if ($locker->address) {
            Assert::assertNotEmpty($locker->address, 'Locker address should not be empty');
        }

        if ($locker->postalCode) {
            Assert::assertValidPolishPostalCode($locker->postalCode, 'Locker postal code must be valid');
        }
    }

    public static function assertCoordinatesValid(float $latitude, float $longitude, string $message = ''): void
    {
        Assert::assertGreaterThanOrEqual(-90, $latitude, $message ?: 'Latitude must be >= -90');
        Assert::assertLessThanOrEqual(90, $latitude, $message ?: 'Latitude must be <= 90');
        Assert::assertGreaterThanOrEqual(-180, $longitude, $message ?: 'Longitude must be >= -180');
        Assert::assertLessThanOrEqual(180, $longitude, $message ?: 'Longitude must be <= 180');
    }

    public static function assertCoordinatesInPoland(float $latitude, float $longitude): void
    {
        // Approximate bounding box for Poland
        Assert::assertGreaterThanOrEqual(49.0, $latitude, 'Latitude should be within Poland bounds');
        Assert::assertLessThanOrEqual(54.8, $latitude, 'Latitude should be within Poland bounds');
        Assert::assertGreaterThanOrEqual(14.1, $longitude, 'Longitude should be within Poland bounds');
        Assert::assertLessThanOrEqual(24.2, $longitude, 'Longitude should be within Poland bounds');
    }

    // Format Validation Assertions

    public static function assertValidTrackingNumber(string $trackingNumber, string $message = ''): void
    {
        Assert::assertNotEmpty($trackingNumber, $message ?: 'Tracking number should not be empty');
        Assert::assertIsString($trackingNumber, 'Tracking number must be string');
        Assert::assertGreaterThanOrEqual(10, strlen($trackingNumber), 'Tracking number too short');
        Assert::assertLessThanOrEqual(30, strlen($trackingNumber), 'Tracking number too long');
    }

    public static function assertValidPolishPostalCode(string $postalCode, string $message = ''): void
    {
        Assert::assertMatchesRegularExpression(
            '/^[0-9]{2}-[0-9]{3}$/',
            $postalCode,
            $message ?: 'Polish postal code must be in XX-XXX format'
        );
    }

    public static function assertValidPaczkomatCode(string $code, string $message = ''): void
    {
        Assert::assertMatchesRegularExpression(
            '/^[A-Z]{3}[0-9]{2,4}[A-Z]?$/',
            $code,
            $message ?: 'Paczkomat code must be in format: XXX## or XXX###X'
        );
    }

    public static function assertValidPolishPhoneNumber(string $phone, string $message = ''): void
    {
        Assert::assertMatchesRegularExpression(
            '/^\+48[0-9]{9}$/',
            $phone,
            $message ?: 'Polish phone number must be in format +48XXXXXXXXX'
        );
    }

    public static function assertParcelDimensionsValid(float $length, float $width, float $height, string $parcelSize): void
    {
        Assert::assertGreaterThan(0, $length, 'Parcel length must be positive');
        Assert::assertGreaterThan(0, $width, 'Parcel width must be positive');
        Assert::assertGreaterThan(0, $height, 'Parcel height must be positive');

        // Check dimensions against parcel size limits
        $maxDimensions = [
            'small' => ['length' => 64, 'width' => 38, 'height' => 8],
            'medium' => ['length' => 64, 'width' => 38, 'height' => 19],
            'large' => ['length' => 64, 'width' => 38, 'height' => 64]
        ];

        if (isset($maxDimensions[$parcelSize])) {
            $limits = $maxDimensions[$parcelSize];
            Assert::assertLessThanOrEqual($limits['length'], $length, "Length exceeds {$parcelSize} parcel limit");
            Assert::assertLessThanOrEqual($limits['width'], $width, "Width exceeds {$parcelSize} parcel limit");
            Assert::assertLessThanOrEqual($limits['height'], $height, "Height exceeds {$parcelSize} parcel limit");
        }
    }

    // Performance Assertions

    public static function assertExecutionTimeWithin(callable $callable, float $maxSeconds, string $message = ''): void
    {
        $startTime = microtime(true);
        $callable();
        $endTime = microtime(true);

        $executionTime = $endTime - $startTime;

        Assert::assertLessThanOrEqual(
            $maxSeconds,
            $executionTime,
            $message ?: "Execution time ({$executionTime}s) should be within {$maxSeconds}s"
        );
    }

    public static function assertMemoryUsageWithin(callable $callable, int $maxBytes, string $message = ''): void
    {
        $memoryBefore = memory_get_usage(true);
        $callable();
        $memoryAfter = memory_get_usage(true);

        $memoryUsed = $memoryAfter - $memoryBefore;

        Assert::assertLessThanOrEqual(
            $maxBytes,
            $memoryUsed,
            $message ?: "Memory usage ({$memoryUsed} bytes) should be within {$maxBytes} bytes"
        );
    }

    // Security Assertions

    public static function assertInputSanitized(string $input, string $output, string $message = ''): void
    {
        $dangerousPatterns = [
            '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/mi',
            '/javascript:/i',
            '/vbscript:/i',
            '/onload=/i',
            '/onerror=/i',
            '/onclick=/i',
            '/\bDROP\s+TABLE\b/i',
            '/\bDELETE\s+FROM\b/i',
            '/\bINSERT\s+INTO\b/i',
            '/\bUPDATE\s+SET\b/i',
            '/\bEXEC\b/i',
            '/\bUNION\s+SELECT\b/i',
        ];

        foreach ($dangerousPatterns as $pattern) {
            Assert::assertDoesNotMatchRegularExpression(
                $pattern,
                $output,
                $message ?: "Output should not contain dangerous pattern: {$pattern}"
            );
        }
    }

    public static function assertNoCredentialsExposed(string $text, array $credentials = [], string $message = ''): void
    {
        $sensitivePatterns = array_merge([
            '/api[_-]?key/i',
            '/secret/i',
            '/password/i',
            '/token/i',
            '/bearer\s+[a-z0-9\-_]+/i',
        ], array_map(fn($cred) => '/'.preg_quote($cred, '/').'/i', $credentials));

        foreach ($sensitivePatterns as $pattern) {
            if (is_string($pattern)) {
                Assert::assertDoesNotMatchRegularExpression(
                    $pattern,
                    $text,
                    $message ?: "Text should not expose credentials matching pattern: {$pattern}"
                );
            }
        }
    }

    public static function assertValidApiResponse(array $response, array $requiredFields = [], string $message = ''): void
    {
        foreach ($requiredFields as $field) {
            Assert::assertArrayHasKey($field, $response, "API response should contain field: {$field}");
        }

        // Check for common API response structure
        if (isset($response['error'])) {
            Assert::assertArrayHasKey('message', $response, 'Error response should contain message');
            Assert::assertIsString($response['error'], 'Error should be string');
            Assert::assertIsString($response['message'], 'Error message should be string');
        }

        if (isset($response['timestamp'])) {
            Assert::assertMatchesRegularExpression(
                '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/',
                $response['timestamp'],
                'Timestamp should be in ISO 8601 format'
            );
        }
    }

    // Business Logic Assertions

    public static function assertShipmentStatusProgression(string $currentStatus, string $previousStatus): void
    {
        $statusProgression = [
            'created' => ['collected', 'cancelled'],
            'collected' => ['in_transit', 'returned'],
            'in_transit' => ['at_destination', 'exception', 'returned'],
            'at_destination' => ['out_for_delivery', 'ready_for_pickup'],
            'out_for_delivery' => ['delivered', 'exception'],
            'ready_for_pickup' => ['delivered', 'expired'],
            'delivered' => [], // Final state
            'cancelled' => [], // Final state
            'returned' => [], // Final state
            'expired' => [], // Final state
        ];

        if (isset($statusProgression[$previousStatus])) {
            Assert::assertContains(
                $currentStatus,
                array_merge($statusProgression[$previousStatus], [$previousStatus]),
                "Status progression from {$previousStatus} to {$currentStatus} is not valid"
            );
        }
    }

    public static function assertCostCalculationReasonable(float $cost, float $weight, float $distance = null): void
    {
        Assert::assertGreaterThan(0, $cost, 'Shipping cost must be positive');
        Assert::assertLessThan(1000, $cost, 'Shipping cost seems unreasonably high');

        // Basic sanity check: cost should generally increase with weight
        $minCostPerKg = 5.0; // Minimum reasonable cost per kg
        $maxCostPerKg = 50.0; // Maximum reasonable cost per kg

        $costPerKg = $cost / $weight;
        Assert::assertGreaterThanOrEqual($minCostPerKg, $costPerKg, 'Cost per kg seems too low');
        Assert::assertLessThanOrEqual($maxCostPerKg, $costPerKg, 'Cost per kg seems too high');
    }

    public static function assertDeliveryTimeReasonable(\DateTimeInterface $createdAt, ?\DateTimeInterface $estimatedDelivery): void
    {
        if (!$estimatedDelivery) {
            return;
        }

        $interval = $createdAt->diff($estimatedDelivery);
        $hours = $interval->days * 24 + $interval->h;

        Assert::assertGreaterThanOrEqual(4, $hours, 'Estimated delivery time seems too fast (< 4 hours)');
        Assert::assertLessThanOrEqual(7 * 24, $hours, 'Estimated delivery time seems too slow (> 7 days)');
    }

    // Batch Assertions

    public static function assertAllItemsValid(array $items, callable $validator, string $message = ''): void
    {
        Assert::assertNotEmpty($items, $message ?: 'Items array should not be empty');

        foreach ($items as $index => $item) {
            try {
                $validator($item);
            } catch (\Exception $e) {
                Assert::fail("Item at index {$index} failed validation: " . $e->getMessage());
            }
        }
    }

    public static function assertBatchResultsConsistent(array $requests, array $responses, string $message = ''): void
    {
        Assert::assertSameSize($requests, $responses, $message ?: 'Requests and responses should have same count');

        for ($i = 0; $i < count($requests); $i++) {
            if (isset($responses[$i])) {
                // Basic consistency checks can be added here
                Assert::assertNotEmpty($responses[$i], "Response {$i} should not be empty");
            }
        }
    }
}