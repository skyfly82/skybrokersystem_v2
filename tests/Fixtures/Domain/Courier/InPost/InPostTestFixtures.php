<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Domain\Courier\InPost;

use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Domain\Courier\InPost\DTO\InPostShipmentRequestDTO;
use App\Domain\Courier\InPost\DTO\InPostShipmentResponseDTO;
use App\Domain\Courier\InPost\DTO\LockerDetailsDTO;
use App\Domain\Courier\InPost\Enum\InPostStatus;
use App\Domain\Courier\InPost\Enum\ParcelSize;

/**
 * Comprehensive Test Fixtures for InPost Service Testing
 *
 * Provides reusable test data for various testing scenarios:
 * - Valid and invalid shipment requests
 * - API responses for different scenarios
 * - Tracking data with various status transitions
 * - Error responses and edge cases
 * - Performance test data
 * - Security test payloads
 * - Webhook payloads
 * - Paczkomat location data
 */
class InPostTestFixtures
{
    // Valid test data
    public static function validShipmentRequest(): array
    {
        return [
            'senderName' => 'Jan Kowalski',
            'senderEmail' => 'jan.kowalski@example.com',
            'senderPhone' => '+48123456789',
            'senderAddress' => 'ul. Warszawska 1',
            'senderCity' => 'Warsaw',
            'senderPostalCode' => '00-001',
            'recipientName' => 'Anna Nowak',
            'recipientEmail' => 'anna.nowak@example.com',
            'recipientPhone' => '+48987654321',
            'recipientAddress' => 'ul. Krakowska 2',
            'recipientCity' => 'Krakow',
            'recipientPostalCode' => '30-001',
            'targetPaczkomat' => 'KRA01A',
            'weight' => 1.5,
            'length' => 20,
            'width' => 15,
            'height' => 10,
            'parcelSize' => 'small',
            'deliveryMethod' => 'paczkomat',
            'codAmount' => null,
            'codCurrency' => 'PLN',
            'insuranceAmount' => null,
            'customerReference' => 'REF-TEST-001'
        ];
    }

    public static function createValidInPostShipmentRequest(): InPostShipmentRequestDTO
    {
        return InPostShipmentRequestDTO::fromArray(self::validShipmentRequest());
    }

    public static function createValidGenericShipmentRequest(): ShipmentRequestDTO
    {
        $request = new ShipmentRequestDTO();
        $data = self::validShipmentRequest();

        foreach ($data as $key => $value) {
            if (property_exists($request, $key)) {
                $request->$key = $value;
            }
        }

        return $request;
    }

    // API Response Fixtures
    public static function successfulShipmentCreationResponse(): array
    {
        return [
            'tracking_number' => 'INPOST123456789012345678',
            'id' => 'shipment-' . uniqid(),
            'status' => 'created',
            'calculated_charge_amount' => 15.50,
            'currency' => 'PLN',
            'service' => 'paczkomat',
            'receiver' => [
                'name' => 'Anna Nowak',
                'email' => 'anna.nowak@example.com',
                'phone' => '+48987654321'
            ],
            'sender' => [
                'name' => 'Jan Kowalski',
                'email' => 'jan.kowalski@example.com',
                'phone' => '+48123456789'
            ],
            'custom_attributes' => [
                'target_point' => 'KRA01A'
            ],
            'created_at' => '2024-01-15T09:00:00Z',
            'estimated_delivery' => '2024-01-17T15:00:00Z'
        ];
    }

    public static function trackingResponseWithFullHistory(): array
    {
        return [
            'tracking_number' => 'INPOST123456789012345678',
            'status' => 'delivered',
            'delivered_at' => '2024-01-17T14:30:00Z',
            'estimated_delivery_date' => '2024-01-17T15:00:00Z',
            'service' => 'paczkomat',
            'tracking' => [
                [
                    'datetime' => '2024-01-17T14:30:00Z',
                    'status' => 'delivered',
                    'description' => 'Package delivered to Paczkomat KRA01A',
                    'location' => 'KRA01A'
                ],
                [
                    'datetime' => '2024-01-17T10:15:00Z',
                    'status' => 'out_for_delivery',
                    'description' => 'Package out for delivery',
                    'location' => 'Krakow Distribution Center'
                ],
                [
                    'datetime' => '2024-01-16T18:45:00Z',
                    'status' => 'at_destination',
                    'description' => 'Package arrived at destination facility',
                    'location' => 'Krakow Distribution Center'
                ],
                [
                    'datetime' => '2024-01-16T10:20:00Z',
                    'status' => 'in_transit',
                    'description' => 'Package in transit between facilities',
                    'location' => 'Warsaw Sorting Center'
                ],
                [
                    'datetime' => '2024-01-15T14:30:00Z',
                    'status' => 'collected',
                    'description' => 'Package collected from sender',
                    'location' => 'Warsaw Collection Point'
                ],
                [
                    'datetime' => '2024-01-15T09:00:00Z',
                    'status' => 'created',
                    'description' => 'Shipment created via API',
                    'location' => 'API'
                ]
            ],
            'receiver' => [
                'name' => 'Anna Nowak',
                'phone' => '+48987654321',
                'email' => 'anna.nowak@example.com'
            ],
            'custom_attributes' => [
                'target_point' => 'KRA01A'
            ]
        ];
    }

    public static function nearbyPaczkomatyResponse(): array
    {
        return [
            'items' => [
                [
                    'name' => 'WAR01A',
                    'location' => [
                        'latitude' => 52.2300,
                        'longitude' => 21.0125
                    ],
                    'address' => [
                        'line1' => 'ul. Marszałkowska 1',
                        'post_code' => '00-001',
                        'city' => 'Warsaw'
                    ],
                    'opening_hours' => '24/7',
                    'status' => 'Operating',
                    'functions' => ['parcel_collect_small', 'parcel_collect_medium'],
                    'payment_available' => true,
                    'distance' => 250
                ],
                [
                    'name' => 'WAR02B',
                    'location' => [
                        'latitude' => 52.2280,
                        'longitude' => 21.0100
                    ],
                    'address' => [
                        'line1' => 'ul. Nowy Świat 15',
                        'post_code' => '00-001',
                        'city' => 'Warsaw'
                    ],
                    'opening_hours' => '24/7',
                    'status' => 'Operating',
                    'functions' => ['parcel_collect_small', 'parcel_collect_medium', 'parcel_collect_large'],
                    'payment_available' => true,
                    'distance' => 450
                ],
                [
                    'name' => 'WAR03C',
                    'location' => [
                        'latitude' => 52.2310,
                        'longitude' => 21.0140
                    ],
                    'address' => [
                        'line1' => 'al. Jerozolimskie 42',
                        'post_code' => '00-002',
                        'city' => 'Warsaw'
                    ],
                    'opening_hours' => '06:00-22:00',
                    'status' => 'Operating',
                    'functions' => ['parcel_collect_small'],
                    'payment_available' => false,
                    'distance' => 680
                ]
            ]
        ];
    }

    // Error Response Fixtures
    public static function validationErrorResponse(): array
    {
        return [
            'error' => 'validation_failed',
            'message' => 'Invalid request data',
            'details' => [
                'receiver.address.post_code' => [
                    'Invalid Polish postal code format. Expected XX-XXX.'
                ],
                'parcels.0.weight.amount' => [
                    'Weight must be between 0.1 and 25 kg.'
                ]
            ],
            'code' => 'VALIDATION_ERROR',
            'timestamp' => '2024-01-15T09:00:00Z'
        ];
    }

    public static function authenticationErrorResponse(): array
    {
        return [
            'error' => 'unauthorized',
            'message' => 'Invalid API key or expired token',
            'code' => 'AUTH_ERROR',
            'timestamp' => '2024-01-15T09:00:00Z'
        ];
    }

    public static function rateLimitErrorResponse(): array
    {
        return [
            'error' => 'rate_limit_exceeded',
            'message' => 'Too many requests. Please slow down.',
            'retry_after' => 60,
            'limit' => 100,
            'remaining' => 0,
            'reset_at' => '2024-01-15T10:00:00Z',
            'timestamp' => '2024-01-15T09:00:00Z'
        ];
    }

    public static function serverErrorResponse(): array
    {
        return [
            'error' => 'internal_server_error',
            'message' => 'A temporary server error occurred. Please try again later.',
            'code' => 'SERVER_ERROR',
            'timestamp' => '2024-01-15T09:00:00Z'
        ];
    }

    // Webhook Fixtures
    public static function webhookStatusUpdatePayload(string $trackingNumber = 'INPOST123456789012345678', string $status = 'delivered'): array
    {
        return [
            'tracking_number' => $trackingNumber,
            'status' => $status,
            'location' => 'KRA01A',
            'timestamp' => '2024-01-17T14:30:00Z',
            'event_type' => 'status_update',
            'description' => 'Package status updated',
            'metadata' => [
                'recipient_notified' => true,
                'delivery_code' => '123456'
            ]
        ];
    }

    public static function webhookDeliveryPayload(): array
    {
        return [
            'tracking_number' => 'INPOST123456789012345678',
            'status' => 'delivered',
            'location' => 'KRA01A',
            'timestamp' => '2024-01-17T14:30:00Z',
            'event_type' => 'delivery',
            'description' => 'Package delivered to Paczkomat',
            'delivery_details' => [
                'recipient_name' => 'Anna Nowak',
                'pickup_code' => '123456',
                'compartment_size' => 'A',
                'delivery_timestamp' => '2024-01-17T14:30:00Z'
            ]
        ];
    }

    public static function webhookExceptionPayload(): array
    {
        return [
            'tracking_number' => 'INPOST123456789012345678',
            'status' => 'exception',
            'location' => 'Warsaw Distribution Center',
            'timestamp' => '2024-01-16T12:00:00Z',
            'event_type' => 'exception',
            'description' => 'Package could not be delivered - recipient unavailable',
            'exception_details' => [
                'exception_code' => 'RECIPIENT_UNAVAILABLE',
                'retry_scheduled' => '2024-01-17T10:00:00Z',
                'max_attempts' => 3,
                'current_attempt' => 1
            ]
        ];
    }

    // Test Data Providers
    public static function parcelSizeTestData(): array
    {
        return [
            'small parcel' => [
                'size' => 'small',
                'dimensions' => ['length' => 15, 'width' => 10, 'height' => 8],
                'weight' => 1.0,
                'valid' => true
            ],
            'medium parcel' => [
                'size' => 'medium',
                'dimensions' => ['length' => 25, 'width' => 20, 'height' => 15],
                'weight' => 5.0,
                'valid' => true
            ],
            'large parcel' => [
                'size' => 'large',
                'dimensions' => ['length' => 40, 'width' => 30, 'height' => 25],
                'weight' => 15.0,
                'valid' => true
            ],
            'oversized parcel' => [
                'size' => 'small',
                'dimensions' => ['length' => 50, 'width' => 40, 'height' => 30],
                'weight' => 1.0,
                'valid' => false
            ]
        ];
    }

    public static function polishPostalCodes(): array
    {
        return [
            ['00-001', true],   // Valid
            ['99-999', true],   // Valid
            ['30-001', true],   // Valid
            ['80-123', true],   // Valid
            ['0-001', false],   // Invalid - wrong format
            ['00001', false],   // Invalid - no dash
            ['AA-001', false],  // Invalid - letters
            ['00-00A', false],  // Invalid - letter in number part
            ['', false],        // Invalid - empty
            ['00-0001', false], // Invalid - too many digits
        ];
    }

    public static function paczkomatCodes(): array
    {
        return [
            ['WAR01', true],    // Valid
            ['WAR01A', true],   // Valid with suffix
            ['KRA123', true],   // Valid with 3-digit number
            ['GDA1234', true],  // Valid with 4-digit number
            ['war01', false],   // Invalid - lowercase
            ['WA1', false],     // Invalid - too short
            ['123WAR', false],  // Invalid - numbers first
            ['WAR', false],     // Invalid - no numbers
            ['', false],        // Invalid - empty
        ];
    }

    public static function phoneNumbers(): array
    {
        return [
            ['+48123456789', true],   // Valid Polish
            ['+48987654321', true],   // Valid Polish
            ['+1234567890', false],   // Invalid - wrong country code for Poland
            ['123456789', false],     // Invalid - no country code
            ['+48abc123456', false],  // Invalid - letters
            ['+481234', false],       // Invalid - too short
            ['', false],              // Invalid - empty
        ];
    }

    // Performance Test Data
    public static function bulkShipmentRequests(int $count = 10): array
    {
        $requests = [];
        $baseData = self::validShipmentRequest();

        for ($i = 1; $i <= $count; $i++) {
            $requestData = $baseData;
            $requestData['recipientName'] = "Bulk Recipient {$i}";
            $requestData['recipientEmail'] = "recipient{$i}@bulk-test.com";
            $requestData['customerReference'] = "BULK-REF-{$i}";

            $requests[] = InPostShipmentRequestDTO::fromArray($requestData);
        }

        return $requests;
    }

    public static function bulkShipmentResponses(int $count = 10): array
    {
        $responses = [];

        for ($i = 1; $i <= $count; $i++) {
            $responses[] = [
                'tracking_number' => sprintf('INPOST12345678901234567%02d', $i),
                'id' => "bulk-shipment-{$i}",
                'status' => 'created',
                'calculated_charge_amount' => 15.50 + ($i * 0.25),
                'currency' => 'PLN'
            ];
        }

        return $responses;
    }

    // Security Test Data
    public static function maliciousInputs(): array
    {
        return [
            'xss_script' => '<script>alert("xss")</script>',
            'sql_injection' => "'; DROP TABLE shipments; --",
            'command_injection' => '; rm -rf /',
            'path_traversal' => '../../../etc/passwd',
            'null_byte' => "valid\0malicious",
            'crlf_injection' => "valid\r\ninjected",
            'ldap_injection' => '*)(|(password=*))',
            'template_injection' => '{{7*7}}',
            'ssi_injection' => '<!--#exec cmd="whoami"-->',
            'unicode_bypass' => '\u003cscript\u003e',
        ];
    }

    // Utility methods
    public static function createInPostShipmentResponseDTO(array $data = []): InPostShipmentResponseDTO
    {
        $defaultData = self::successfulShipmentCreationResponse();
        $data = array_merge($defaultData, $data);

        return InPostShipmentResponseDTO::fromArray([
            'trackingNumber' => $data['tracking_number'],
            'shipmentId' => $data['id'],
            'status' => $data['status'],
            'labelUrl' => null,
            'estimatedDelivery' => $data['estimated_delivery'] ?? null,
            'paczkomatCode' => $data['custom_attributes']['target_point'] ?? null,
            'totalAmount' => $data['calculated_charge_amount'],
            'codAmount' => null,
            'parcelDimensions' => [
                'width' => 15,
                'height' => 10,
                'length' => 20,
                'weight' => 1.5,
            ]
        ]);
    }

    public static function createTrackingDetailsDTO(array $data = []): TrackingDetailsDTO
    {
        $defaultData = self::trackingResponseWithFullHistory();
        $data = array_merge($defaultData, $data);

        return TrackingDetailsDTO::fromArray([
            'trackingNumber' => $data['tracking_number'],
            'status' => $data['status'],
            'statusDescription' => InPostStatus::tryFrom($data['status'])->getDisplayName(),
            'estimatedDelivery' => $data['estimated_delivery_date'] ?? null,
            'deliveredAt' => $data['delivered_at'] ?? null,
            'events' => $data['tracking'],
            'currentLocation' => $data['tracking'][0]['location'] ?? null,
            'recipientName' => $data['receiver']['name'] ?? null,
            'recipientPhone' => $data['receiver']['phone'] ?? null,
            'deliveryMethod' => $data['service'] ?? null,
            'lockerName' => $data['custom_attributes']['target_point'] ?? null,
            'lockerAddress' => null,
        ]);
    }

    public static function createLockerDetailsDTO(array $data = []): LockerDetailsDTO
    {
        $defaultData = [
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
        ];

        $data = array_merge($defaultData, $data);

        return LockerDetailsDTO::fromArray($data);
    }

    // Random data generators
    public static function randomTrackingNumber(): string
    {
        return 'INPOST' . str_pad((string) random_int(1, 999999999999999999), 18, '0', STR_PAD_LEFT);
    }

    public static function randomPolishPostalCode(): string
    {
        return sprintf('%02d-%03d', random_int(10, 99), random_int(100, 999));
    }

    public static function randomPaczkomatCode(): string
    {
        $cities = ['WAR', 'KRA', 'GDA', 'WRO', 'POZ', 'LOD'];
        $city = $cities[array_rand($cities)];
        $number = str_pad((string) random_int(1, 999), 2, '0', STR_PAD_LEFT);
        $suffix = random_int(0, 1) ? chr(65 + random_int(0, 25)) : '';

        return $city . $number . $suffix;
    }
}