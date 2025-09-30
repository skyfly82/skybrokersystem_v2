<?php

declare(strict_types=1);

namespace App\Courier\Exception;

use App\Courier\Enum\CourierType;

/**
 * Label generation exception
 */
class LabelException extends CourierException
{
    /**
     * Create label generation failed exception
     */
    public static function generationFailed(
        string $shipmentId,
        string $reason,
        ?CourierType $courierType = null
    ): self {
        return new self(
            message: sprintf('Failed to generate label for shipment %s: %s', $shipmentId, $reason),
            code: 400,
            courierType: $courierType,
            context: [
                'shipment_id' => $shipmentId,
                'reason' => $reason
            ]
        );
    }

    /**
     * Create unsupported format exception
     */
    public static function unsupportedFormat(
        string $format,
        array $supportedFormats = [],
        ?CourierType $courierType = null
    ): self {
        return new self(
            message: sprintf('Unsupported label format: %s', $format),
            code: 400,
            courierType: $courierType,
            context: [
                'requested_format' => $format,
                'supported_formats' => $supportedFormats
            ]
        );
    }

    /**
     * Create label not available exception
     */
    public static function notAvailable(
        string $shipmentId,
        string $reason = 'Label not yet available',
        ?CourierType $courierType = null
    ): self {
        return new self(
            message: sprintf('Label not available for shipment %s: %s', $shipmentId, $reason),
            code: 404,
            courierType: $courierType,
            context: [
                'shipment_id' => $shipmentId,
                'reason' => $reason
            ]
        );
    }
}