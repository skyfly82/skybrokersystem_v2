<?php

declare(strict_types=1);

namespace App\Tests\Fixtures;

/**
 * MEEST API Response Fixtures - TEST ENVIRONMENT ONLY
 *
 * ⚠️  WARNING: CONFIGURED FOR TEST ENVIRONMENT ONLY ⚠️
 * Base URL: https://mwl-stage.meest.com/mwl (TEST ONLY)
 * DO NOT USE IN PRODUCTION!
 *
 * Contains real-world API response data from MEEST correspondence including:
 * - Test credentials (BLPAMST / h+gl3P3(Wl) - TEST ENVIRONMENT
 * - Test tracking number (BLP68A82A025DBC2PLTEST01)
 * - Error responses ("Non-unique parcel number", "Any routing not found")
 * - Value validation responses (localTotalValue, items.value.value)
 */
class MeestApiResponseFixtures
{
    /**
     * Authentication response for test credentials
     */
    public static function getAuthenticationResponse(): array
    {
        return [
            'access_token' => 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJhdWQiOiI5NzVmNjNiMS1hOTMwLTQwZTMtOGY5Mi1mNGE3YWYzZGJjOTgiLCJqdGkiOiI4MzY2Yzk4N2U5ZGQyNmVmMzJlNzE3MGFkZDJjNzIxNDY3NTI1Mjk4Nzg5NmQ2NTY5YjA5NzM0NTAyMzgyN2VmZDgyNGEzODdiMTIyM2Y5YSIsImlhdCI6MTcwNTQwNzQwOCwibmJmIjoxNzA1NDA3NDA4LCJleHAiOjE3MDU0OTM4MDgsInN1YiI6IjI2NjI0Iiwic2NvcGVzIjpbXX0',
            'token_type' => 'Bearer',
            'expires_in' => 86400
        ];
    }

    /**
     * Standard shipment creation request with all required fields
     */
    public static function getCreateShipmentRequest(): array
    {
        return [
            'sender' => [
                'first_name' => 'Jan',
                'last_name' => 'Kowalski',
                'phone' => '+48123456789',
                'email' => 'jan.kowalski@example.com',
                'country' => 'PL',
                'city' => 'Warsaw',
                'address' => 'ul. Testowa 123/45',
                'postal_code' => '00-001',
                'company' => 'Test Company Sp. z o.o.'
            ],
            'recipient' => [
                'first_name' => 'John',
                'last_name' => 'Smith',
                'phone' => '+1234567890',
                'email' => 'john.smith@example.com',
                'country' => 'US',
                'city' => 'New York',
                'address' => '123 Main Street, Apt 4B',
                'postal_code' => '10001'
            ],
            'parcel' => [
                'weight' => 1.5,
                'length' => 20.0,
                'width' => 15.0,
                'height' => 10.0,
                'value' => [
                    'localTotalValue' => 150.00, // Required by MEEST API
                    'localCurrency' => 'USD'
                ],
                'contents' => 'Books and documents',
                'description' => 'Educational materials',
                'items' => [
                    [
                        'description' => 'Programming book',
                        'quantity' => 2,
                        'weight' => 0.8,
                        'value' => [
                            'value' => 75.00 // Required by MEEST API
                        ]
                    ],
                    [
                        'description' => 'Technical documents',
                        'quantity' => 1,
                        'weight' => 0.7,
                        'value' => [
                            'value' => 75.00 // Required by MEEST API
                        ]
                    ]
                ]
            ],
            'service_type' => 'standard',
            'special_instructions' => 'Handle with care - fragile contents',
            'require_signature' => true,
            'delivery_date' => (new \DateTimeImmutable('+3 days'))->format('Y-m-d')
        ];
    }

    /**
     * Successful shipment creation response
     */
    public static function getCreateShipmentResponse(): array
    {
        return [
            'tracking_number' => 'BLP68A82A025DBC2PLTEST01',
            'shipment_id' => 'SHIP-2024-001234',
            'status' => 'created',
            'estimated_delivery' => '2024-01-18T14:00:00Z',
            'total_cost' => 45.75,
            'currency' => 'USD',
            'label_url' => 'https://api.meest.com/labels/BLP68A82A025DBC2PLTEST01.pdf',
            'services' => [
                'signature_required' => true,
                'insurance' => true
            ]
        ];
    }

    /**
     * Return shipment creation request
     */
    public static function getCreateReturnShipmentRequest(): array
    {
        return [
            'original_tracking_number' => 'BLP68A82A025DBC2PLTEST01',
            'createReturnParcel' => true, // Specific flag from correspondence
            'sender' => [
                'first_name' => 'Return',
                'last_name' => 'Customer',
                'phone' => '+1234567890',
                'email' => 'returns@example.com',
                'country' => 'US',
                'city' => 'New York',
                'address' => '123 Return Address',
                'postal_code' => '10001'
            ],
            'recipient' => [
                'first_name' => 'Jan',
                'last_name' => 'Kowalski',
                'phone' => '+48123456789',
                'email' => 'jan.kowalski@example.com',
                'country' => 'PL',
                'city' => 'Warsaw',
                'address' => 'ul. Testowa 123/45',
                'postal_code' => '00-001'
            ],
            'parcel' => [
                'weight' => 1.2,
                'length' => 18.0,
                'width' => 12.0,
                'height' => 8.0,
                'value' => [
                    'localTotalValue' => 120.00,
                    'localCurrency' => 'USD'
                ],
                'contents' => 'Returned merchandise',
                'reason' => 'Customer dissatisfaction'
            ]
        ];
    }

    /**
     * Return shipment creation response
     */
    public static function getCreateReturnShipmentResponse(): array
    {
        return [
            'tracking_number' => 'BLP68A82A025DBC2PLTEST02',
            'shipment_id' => 'RETURN-2024-001234',
            'status' => 'created',
            'original_tracking_number' => 'BLP68A82A025DBC2PLTEST01',
            'estimated_delivery' => '2024-01-20T16:00:00Z',
            'total_cost' => 35.50,
            'currency' => 'USD',
            'label_url' => 'https://api.meest.com/labels/BLP68A82A025DBC2PLTEST02.pdf',
            'return_authorization' => 'RMA-2024-5678'
        ];
    }

    /**
     * Tracking response for test package BLP68A82A025DBC2PLTEST01
     */
    public static function getTrackingResponse(): array
    {
        return [
            'tracking_number' => 'BLP68A82A025DBC2PLTEST01',
            'lastMileTrackingNumber' => 'LM025DBC2PL',
            'statusDate' => '2024-01-15T10:30:00Z',
            'statusCode' => '606',
            'statusText' => 'Arrived at local HUB',
            'country' => 'Poland',
            'city' => 'Warsaw',
            'eta' => '2024-01-16T14:00:00Z',
            'pickupDate' => '2024-01-12T09:15:00Z',
            'recipientSurname' => 'Kowalski',
            'events' => [
                [
                    'timestamp' => '2024-01-15T10:30:00Z',
                    'status' => '606',
                    'location' => 'Warsaw Local HUB',
                    'description' => 'Package arrived at local distribution center'
                ],
                [
                    'timestamp' => '2024-01-14T16:45:00Z',
                    'status' => '300',
                    'location' => 'Sorting Facility Berlin',
                    'description' => 'Package in transit through European hub'
                ],
                [
                    'timestamp' => '2024-01-13T14:20:00Z',
                    'status' => '200',
                    'location' => 'International Facility',
                    'description' => 'Package accepted for international transport'
                ],
                [
                    'timestamp' => '2024-01-12T09:15:00Z',
                    'status' => '100',
                    'location' => 'New York Collection Point',
                    'description' => 'Package collected from sender'
                ]
            ],
            'delivery_instructions' => 'Signature required',
            'special_handling' => ['fragile', 'signature_required']
        ];
    }

    /**
     * Error response: Non-unique parcel number
     */
    public static function getNonUniqueParcelNumberError(): array
    {
        return [
            'error' => 'Non-unique parcel number',
            'message' => 'Parcel number BLP68A82A025DBC2PLTEST01 already exists in the system. Please use a different reference or wait before retrying.',
            'code' => 'DUPLICATE_PARCEL_NUMBER',
            'details' => [
                'existing_parcel' => 'BLP68A82A025DBC2PLTEST01',
                'created_date' => '2024-01-12T09:15:00Z',
                'suggestion' => 'Use auto-generated tracking number or modify reference'
            ]
        ];
    }

    /**
     * Error response: Any routing not found
     */
    public static function getAnyRoutingNotFoundError(): array
    {
        return [
            'error' => 'Any routing not found',
            'message' => 'No routing available for the specified destination. Service not available for this route.',
            'code' => 'NO_ROUTING_AVAILABLE',
            'details' => [
                'origin_country' => 'PL',
                'destination_country' => 'ZZ', // Invalid country
                'service_type' => 'standard',
                'suggestion' => 'Check destination address or try alternative service type'
            ]
        ];
    }

    /**
     * Error response: Missing localTotalValue
     */
    public static function getMissingLocalTotalValueError(): array
    {
        return [
            'error' => 'Validation failed',
            'message' => 'parcel.value.localTotalValue is required for all shipments',
            'code' => 'MISSING_REQUIRED_FIELD',
            'details' => [
                'field' => 'parcel.value.localTotalValue',
                'requirement' => 'Must be a positive number representing total parcel value in local currency'
            ]
        ];
    }

    /**
     * Error response: Missing items value
     */
    public static function getMissingItemsValueError(): array
    {
        return [
            'error' => 'Validation failed',
            'message' => 'parcel.items.0.value.value is required when items are specified',
            'code' => 'MISSING_REQUIRED_FIELD',
            'details' => [
                'field' => 'parcel.items[0].value.value',
                'requirement' => 'Each item must have a value specified'
            ]
        ];
    }

    /**
     * All supported countries with their currencies
     */
    public static function getSupportedCountries(): array
    {
        return [
            ['code' => 'PL', 'currency' => 'PLN', 'name' => 'Poland'],
            ['code' => 'US', 'currency' => 'USD', 'name' => 'United States'],
            ['code' => 'CA', 'currency' => 'CAD', 'name' => 'Canada'],
            ['code' => 'GB', 'currency' => 'GBP', 'name' => 'United Kingdom'],
            ['code' => 'DE', 'currency' => 'EUR', 'name' => 'Germany'],
            ['code' => 'FR', 'currency' => 'EUR', 'name' => 'France'],
            ['code' => 'IT', 'currency' => 'EUR', 'name' => 'Italy'],
            ['code' => 'ES', 'currency' => 'EUR', 'name' => 'Spain'],
            ['code' => 'UA', 'currency' => 'UAH', 'name' => 'Ukraine'],
            ['code' => 'AU', 'currency' => 'AUD', 'name' => 'Australia'],
            ['code' => 'JP', 'currency' => 'JPY', 'name' => 'Japan']
        ];
    }

    /**
     * Test tracking scenarios for different scenarios
     */
    public static function getTrackingScenarios(): array
    {
        return [
            'normal' => [
                'trackingNumber' => 'BLP68A82A025DBC2PLTEST01',
                'statusCode' => '606',
                'statusText' => 'Arrived at local HUB',
                'eta' => (new \DateTimeImmutable('+1 day'))->format('Y-m-d H:i:s'),
                'delayRisk' => ['total' => 0.2, 'level' => 'low']
            ],
            'delayed' => [
                'trackingNumber' => 'BLP68A82A025DBC2PLTEST03',
                'statusCode' => '300',
                'statusText' => 'In transit - delayed',
                'eta' => (new \DateTimeImmutable('+3 days'))->format('Y-m-d H:i:s'),
                'delayRisk' => ['total' => 0.8, 'level' => 'high']
            ],
            'exception' => [
                'trackingNumber' => 'BLP68A82A025DBC2PLTEST04',
                'statusCode' => '999',
                'statusText' => 'Exception - customs hold',
                'delayRisk' => ['total' => 0.9, 'level' => 'high']
            ],
            'delivered' => [
                'trackingNumber' => 'BLP68A82A025DBC2PLTEST05',
                'statusCode' => '500',
                'statusText' => 'Delivered',
                'deliveredDate' => (new \DateTimeImmutable('-1 hour'))->format('Y-m-d H:i:s'),
                'delayRisk' => ['total' => 0.0, 'level' => 'low']
            ]
        ];
    }

    /**
     * AI/ML prediction response
     */
    public static function getAIPredictionsResponse(): array
    {
        return [
            'predictions' => [
                [
                    'status' => 'out_for_delivery',
                    'statusText' => 'Out for delivery',
                    'probability' => 0.85,
                    'estimatedTimeHours' => 8,
                    'confidence' => 0.92
                ],
                [
                    'status' => 'delivered',
                    'statusText' => 'Delivered',
                    'probability' => 0.75,
                    'estimatedTimeHours' => 24,
                    'confidence' => 0.88
                ],
                [
                    'status' => 'delivery_attempt',
                    'statusText' => 'Delivery attempted',
                    'probability' => 0.15,
                    'estimatedTimeHours' => 12,
                    'confidence' => 0.65
                ]
            ],
            'delayRisk' => [
                'total' => 0.25,
                'level' => 'low',
                'factors' => [
                    'location_risk' => 0.1,
                    'time_risk' => 0.05,
                    'weather_risk' => 0.1
                ],
                'recommendations' => [
                    'Monitor for weather delays',
                    'Notify recipient of upcoming delivery'
                ]
            ],
            'suggestedActions' => [
                [
                    'type' => 'notify_recipient',
                    'priority' => 'medium',
                    'message' => 'Notify recipient of upcoming delivery',
                    'automated' => true
                ]
            ],
            'modelVersion' => 'v2.1',
            'confidence' => 0.89
        ];
    }

    /**
     * Batch tracking response
     */
    public static function getBatchTrackingResponse(): array
    {
        return [
            'BLP68A82A025DBC2PLTEST01' => self::getTrackingResponse(),
            'BLP68A82A025DBC2PLTEST02' => [
                'tracking_number' => 'BLP68A82A025DBC2PLTEST02',
                'statusCode' => '400',
                'statusText' => 'Out for delivery',
                'eta' => (new \DateTimeImmutable('+4 hours'))->format('Y-m-d H:i:s')
            ]
        ];
    }

    /**
     * Analytics response data
     */
    public static function getAnalyticsResponse(): array
    {
        return [
            'period' => '30d',
            'summary' => [
                'total_shipments' => 1247,
                'delivered' => 1156,
                'in_transit' => 67,
                'delayed' => 18,
                'exceptions' => 6
            ],
            'delivery_performance' => [
                'on_time_rate' => 0.928,
                'average_delivery_time' => 68.5,
                'delay_rate' => 0.072
            ],
            'status_distribution' => [
                'created' => 45,
                'accepted' => 78,
                'in_transit' => 234,
                'arrived_at_local_hub' => 156,
                'out_for_delivery' => 89,
                'delivered' => 1156
            ],
            'predictions_accuracy' => [
                'overall' => 0.912,
                'delivery_time' => 0.887,
                'delay_detection' => 0.945
            ]
        ];
    }

    /**
     * Webhook payload examples
     */
    public static function getWebhookPayloads(): array
    {
        return [
            'status_update' => [
                'trackingNumber' => 'BLP68A82A025DBC2PLTEST01',
                'status' => 'delivered',
                'location' => 'Warsaw, Poland',
                'timestamp' => (new \DateTimeImmutable())->format('c'),
                'metadata' => [
                    'delivery_signature' => 'J.Kowalski',
                    'delivery_notes' => 'Left at reception'
                ]
            ],
            'exception' => [
                'trackingNumber' => 'BLP68A82A025DBC2PLTEST02',
                'status' => 'exception',
                'location' => 'Customs facility',
                'timestamp' => (new \DateTimeImmutable())->format('c'),
                'exception_type' => 'customs_hold',
                'exception_details' => 'Additional documentation required'
            ]
        ];
    }
}