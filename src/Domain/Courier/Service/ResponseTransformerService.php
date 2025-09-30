<?php

declare(strict_types=1);

namespace App\Domain\Courier\Service;

use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Domain\Courier\DTO\RatingResponseDTO;
use App\Domain\Courier\DTO\LabelResponseDTO;
use App\Domain\Courier\Enum\LabelFormat;
use App\Domain\Courier\Exception\CourierIntegrationException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * Response transformation service for converting courier API responses to standardized DTOs
 * Migrated from CakePHP array mapping to modern serialization patterns
 */
class ResponseTransformerService
{
    public function __construct(
        private SerializerInterface $serializer,
        private LoggerInterface $logger
    ) {}

    /**
     * Transform courier API response to ShipmentResponseDTO
     */
    public function transformShipmentResponse(
        array $response,
        string $courierName,
        array $mappingConfig = []
    ): ShipmentResponseDTO {
        try {
            $this->logger->debug("Transforming shipment response", [
                'courier' => $courierName,
                'response_keys' => array_keys($response),
            ]);

            $mapping = $this->getShipmentMapping($courierName, $mappingConfig);
            $normalizedData = $this->applyMapping($response, $mapping);

            // Validate required fields
            $this->validateShipmentResponse($normalizedData);

            return ShipmentResponseDTO::fromArray($normalizedData);

        } catch (\Throwable $e) {
            $this->logger->error("Failed to transform shipment response", [
                'courier' => $courierName,
                'error' => $e->getMessage(),
                'response' => $response,
            ]);

            throw new CourierIntegrationException(
                "Failed to transform shipment response from {$courierName}: {$e->getMessage()}",
                0,
                $e
            );
        }
    }

    /**
     * Transform courier API response to TrackingDetailsDTO
     */
    public function transformTrackingResponse(
        array $response,
        string $courierName,
        array $mappingConfig = []
    ): TrackingDetailsDTO {
        try {
            $this->logger->debug("Transforming tracking response", [
                'courier' => $courierName,
                'response_keys' => array_keys($response),
            ]);

            $mapping = $this->getTrackingMapping($courierName, $mappingConfig);
            $normalizedData = $this->applyMapping($response, $mapping);

            // Transform tracking events
            if (isset($response['events']) || isset($response['tracking_events'])) {
                $normalizedData['tracking_events'] = $this->transformTrackingEvents(
                    $response['events'] ?? $response['tracking_events'] ?? [],
                    $courierName
                );
            }

            return TrackingDetailsDTO::fromArray($normalizedData);

        } catch (\Throwable $e) {
            $this->logger->error("Failed to transform tracking response", [
                'courier' => $courierName,
                'error' => $e->getMessage(),
                'response' => $response,
            ]);

            throw new CourierIntegrationException(
                "Failed to transform tracking response from {$courierName}: {$e->getMessage()}",
                0,
                $e
            );
        }
    }

    /**
     * Transform courier API response to RatingResponseDTO
     */
    public function transformRatingResponse(
        array $response,
        string $courierName,
        array $mappingConfig = []
    ): RatingResponseDTO {
        try {
            $this->logger->debug("Transforming rating response", [
                'courier' => $courierName,
                'response_keys' => array_keys($response),
            ]);

            $mapping = $this->getRatingMapping($courierName, $mappingConfig);
            $normalizedData = $this->applyMapping($response, $mapping);

            // Transform surcharges
            if (isset($response['surcharges']) || isset($response['additional_charges'])) {
                $normalizedData['surcharges'] = $this->transformSurcharges(
                    $response['surcharges'] ?? $response['additional_charges'] ?? [],
                    $courierName
                );
            }

            return RatingResponseDTO::fromApiResponse($normalizedData);

        } catch (\Throwable $e) {
            $this->logger->error("Failed to transform rating response", [
                'courier' => $courierName,
                'error' => $e->getMessage(),
                'response' => $response,
            ]);

            throw new CourierIntegrationException(
                "Failed to transform rating response from {$courierName}: {$e->getMessage()}",
                0,
                $e
            );
        }
    }

    /**
     * Transform courier API response to LabelResponseDTO
     */
    public function transformLabelResponse(
        array $response,
        string $courierName,
        LabelFormat $format,
        array $mappingConfig = []
    ): LabelResponseDTO {
        try {
            $this->logger->debug("Transforming label response", [
                'courier' => $courierName,
                'format' => $format->value,
                'response_keys' => array_keys($response),
            ]);

            $mapping = $this->getLabelMapping($courierName, $mappingConfig);
            $normalizedData = $this->applyMapping($response, $mapping);
            $normalizedData['format'] = $format;

            return LabelResponseDTO::fromApiResponse($normalizedData, $format);

        } catch (\Throwable $e) {
            $this->logger->error("Failed to transform label response", [
                'courier' => $courierName,
                'format' => $format->value,
                'error' => $e->getMessage(),
                'response' => $response,
            ]);

            throw new CourierIntegrationException(
                "Failed to transform label response from {$courierName}: {$e->getMessage()}",
                0,
                $e
            );
        }
    }

    /**
     * Apply field mapping to response data
     */
    private function applyMapping(array $response, array $mapping): array
    {
        $result = [];

        foreach ($mapping as $targetField => $sourceField) {
            if (is_array($sourceField)) {
                // Handle nested mapping
                if (isset($sourceField['path'])) {
                    $value = $this->getNestedValue($response, $sourceField['path']);
                } else {
                    $value = $this->applyMapping($response, $sourceField);
                }

                // Apply transformation if specified
                if (isset($sourceField['transform']) && is_callable($sourceField['transform'])) {
                    $value = $sourceField['transform']($value);
                }
            } else {
                // Simple field mapping
                $value = $this->getNestedValue($response, $sourceField);
            }

            if ($value !== null) {
                $result[$targetField] = $value;
            }
        }

        return $result;
    }

    /**
     * Get nested value from array using dot notation
     */
    private function getNestedValue(array $data, string $path)
    {
        $keys = explode('.', $path);
        $value = $data;

        foreach ($keys as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
    }

    /**
     * Get shipment response mapping for courier
     */
    private function getShipmentMapping(string $courierName, array $customMapping = []): array
    {
        $defaultMapping = [
            'shipment_id' => 'id',
            'tracking_number' => 'tracking_number',
            'courier_reference' => 'reference',
            'status' => 'status',
            'created_at' => 'created_at',
            'estimated_delivery' => 'estimated_delivery_date',
        ];

        $courierMappings = [
            'inpost' => [
                'shipment_id' => 'id',
                'tracking_number' => 'tracking_number',
                'courier_reference' => 'id',
                'status' => 'status',
                'created_at' => 'created_at',
                'estimated_delivery' => 'estimated_delivery_date',
                'service_type' => 'service',
                'pickup_point_id' => 'target_point',
            ],
            'dhl' => [
                'shipment_id' => 'shipmentTrackingNumber',
                'tracking_number' => 'shipmentTrackingNumber',
                'courier_reference' => 'dispatchConfirmationNumber',
                'status' => 'shipmentDetails.0.status',
                'created_at' => 'shipmentDetails.0.shipmentTimestamp',
            ],
            'ups' => [
                'shipment_id' => 'ShipmentResponse.ShipmentResults.ShipmentIdentificationNumber',
                'tracking_number' => 'ShipmentResponse.ShipmentResults.PackageResults.0.TrackingNumber',
                'courier_reference' => 'ShipmentResponse.ShipmentResults.ShipmentIdentificationNumber',
            ],
        ];

        $mapping = $courierMappings[strtolower($courierName)] ?? $defaultMapping;
        return array_merge($mapping, $customMapping);
    }

    /**
     * Get tracking response mapping for courier
     */
    private function getTrackingMapping(string $courierName, array $customMapping = []): array
    {
        $defaultMapping = [
            'tracking_number' => 'tracking_number',
            'status' => 'status',
            'status_description' => 'status_description',
            'current_location' => 'current_location',
            'estimated_delivery' => 'estimated_delivery',
            'delivered_at' => 'delivered_at',
        ];

        $courierMappings = [
            'inpost' => [
                'tracking_number' => 'tracking_number',
                'status' => 'status',
                'status_description' => 'status_description',
                'current_location' => 'custom_attributes.target_point_details.name',
                'estimated_delivery' => 'expected_flow.0.estimated_delivery_date',
            ],
            'dhl' => [
                'tracking_number' => 'shipmentTrackingNumber',
                'status' => 'status.status',
                'status_description' => 'status.description',
                'current_location' => 'status.location.address.addressLocality',
            ],
        ];

        $mapping = $courierMappings[strtolower($courierName)] ?? $defaultMapping;
        return array_merge($mapping, $customMapping);
    }

    /**
     * Get rating response mapping for courier
     */
    private function getRatingMapping(string $courierName, array $customMapping = []): array
    {
        $defaultMapping = [
            'service_code' => 'service_code',
            'service_name' => 'service_name',
            'base_rate' => 'rate',
            'currency' => 'currency',
            'total_rate' => 'total_rate',
            'transit_days' => 'transit_days',
        ];

        return array_merge($defaultMapping, $customMapping);
    }

    /**
     * Get label response mapping for courier
     */
    private function getLabelMapping(string $courierName, array $customMapping = []): array
    {
        $defaultMapping = [
            'tracking_number' => 'tracking_number',
            'shipment_id' => 'shipment_id',
            'label_data' => 'label_data',
            'file_name' => 'file_name',
            'mime_type' => 'content_type',
        ];

        return array_merge($defaultMapping, $customMapping);
    }

    /**
     * Transform tracking events array
     */
    private function transformTrackingEvents(array $events, string $courierName): array
    {
        $transformed = [];

        foreach ($events as $event) {
            $transformed[] = [
                'timestamp' => $this->parseTimestamp($event['timestamp'] ?? $event['date'] ?? null),
                'status' => $event['status'] ?? $event['event_code'] ?? '',
                'description' => $event['description'] ?? $event['event_description'] ?? '',
                'location' => $this->extractLocation($event),
                'metadata' => $event,
            ];
        }

        // Sort by timestamp descending (newest first)
        usort($transformed, function ($a, $b) {
            return ($b['timestamp']?->getTimestamp() ?? 0) <=> ($a['timestamp']?->getTimestamp() ?? 0);
        });

        return $transformed;
    }

    /**
     * Transform surcharges array
     */
    private function transformSurcharges(array $surcharges, string $courierName): array
    {
        $transformed = [];

        foreach ($surcharges as $surcharge) {
            $transformed[] = [
                'type' => $surcharge['type'] ?? $surcharge['code'] ?? 'unknown',
                'description' => $surcharge['description'] ?? $surcharge['name'] ?? '',
                'amount' => (float) ($surcharge['amount'] ?? $surcharge['value'] ?? 0),
            ];
        }

        return $transformed;
    }

    /**
     * Parse timestamp from various formats
     */
    private function parseTimestamp($timestamp): ?\DateTimeInterface
    {
        if (!$timestamp) {
            return null;
        }

        try {
            return new \DateTimeImmutable($timestamp);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Extract location information from event
     */
    private function extractLocation(array $event): ?string
    {
        $locationFields = [
            'location',
            'city',
            'address.city',
            'facility.name',
            'depot.name',
        ];

        foreach ($locationFields as $field) {
            $location = $this->getNestedValue($event, $field);
            if ($location) {
                return $location;
            }
        }

        return null;
    }

    /**
     * Validate required fields in shipment response
     */
    private function validateShipmentResponse(array $data): void
    {
        $required = ['shipment_id', 'tracking_number'];

        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new \InvalidArgumentException("Missing required field: {$field}");
            }
        }
    }
}