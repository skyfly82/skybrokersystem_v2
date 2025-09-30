<?php

declare(strict_types=1);

namespace App\Courier\Exception;

use App\Courier\Enum\CourierType;

/**
 * Shipment-specific exception
 */
class ShipmentException extends CourierException
{
    /**
     * Create shipment not found exception
     */
    public static function notFound(
        string $shipmentId,
        ?CourierType $courierType = null
    ): self {
        return new self(
            message: sprintf('Shipment %s not found', $shipmentId),
            code: 404,
            courierType: $courierType,
            context: ['shipment_id' => $shipmentId]
        );
    }

    /**
     * Create shipment creation failed exception
     */
    public static function creationFailed(
        string $reason,
        CourierType $courierType,
        array $requestData = []
    ): self {
        return new self(
            message: sprintf('Failed to create shipment: %s', $reason),
            code: 400,
            courierType: $courierType,
            context: [
                'reason' => $reason,
                'request_data' => $requestData
            ]
        );
    }

    /**
     * Create shipment cancellation failed exception
     */
    public static function cancellationFailed(
        string $shipmentId,
        string $reason,
        ?CourierType $courierType = null
    ): self {
        return new self(
            message: sprintf('Failed to cancel shipment %s: %s', $shipmentId, $reason),
            code: 400,
            courierType: $courierType,
            context: [
                'shipment_id' => $shipmentId,
                'reason' => $reason
            ]
        );
    }

    /**
     * Create tracking unavailable exception
     */
    public static function trackingUnavailable(
        string $trackingNumber,
        ?CourierType $courierType = null
    ): self {
        return new self(
            message: sprintf('Tracking information unavailable for %s', $trackingNumber),
            code: 404,
            courierType: $courierType,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    /**
     * Create invalid shipment data exception
     */
    public static function invalidData(
        string $field,
        string $reason,
        ?CourierType $courierType = null
    ): self {
        return new self(
            message: sprintf('Invalid shipment data for field %s: %s', $field, $reason),
            code: 422,
            courierType: $courierType,
            context: [
                'field' => $field,
                'reason' => $reason
            ]
        );
    }
}