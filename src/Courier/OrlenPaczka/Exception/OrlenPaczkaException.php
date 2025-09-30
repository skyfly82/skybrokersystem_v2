<?php

declare(strict_types=1);

namespace App\Courier\OrlenPaczka\Exception;

use App\Courier\Exception\CourierException;
use App\Courier\Enum\CourierType;

/**
 * Orlen Paczka specific exception
 */
class OrlenPaczkaException extends CourierException
{
    private function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous, CourierType::ORLEN_PACZKA, $context);
    }

    public static function authenticationFailed(string $reason = 'Authentication failed'): self
    {
        return new self(
            'Orlen Paczka authentication failed: ' . $reason,
            401,
            context: ['reason' => $reason]
        );
    }

    public static function shipmentCreationFailed(string $reason): self
    {
        return new self(
            'Orlen Paczka shipment creation failed: ' . $reason,
            400,
            context: ['reason' => $reason]
        );
    }

    public static function trackingNotFound(string $trackingNumber): self
    {
        return new self(
            "Orlen Paczka tracking not found for number: {$trackingNumber}",
            404,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    public static function validationError(string $message, array $errors = []): self
    {
        return new self(
            'Orlen Paczka validation error: ' . $message,
            422,
            context: ['validation_errors' => $errors]
        );
    }

    public static function apiError(string $message, int $statusCode = 500): self
    {
        return new self(
            'Orlen Paczka API error: ' . $message,
            $statusCode,
            context: ['http_status' => $statusCode]
        );
    }

    public static function apiRateLimit(int $retryAfter = null): self
    {
        $message = 'Orlen Paczka API rate limit exceeded';
        if ($retryAfter) {
            $message .= ". Retry after {$retryAfter} seconds";
        }

        return new self(
            $message,
            429,
            context: ['retry_after' => $retryAfter]
        );
    }

    public static function invalidWeight(float $weight): self
    {
        return new self(
            "Orlen Paczka invalid package weight: {$weight}kg. Must be between 0.1kg and 25kg",
            422,
            context: ['weight' => $weight, 'max_weight' => 25.0]
        );
    }

    public static function domesticOnly(): self
    {
        return new self(
            'Orlen Paczka only supports domestic (Poland) shipments',
            400,
            context: ['supported_countries' => ['PL']]
        );
    }

    public static function invalidPickupPoint(string $pickupPointId): self
    {
        return new self(
            "Invalid Orlen Paczka pickup point: {$pickupPointId}",
            422,
            context: ['pickup_point_id' => $pickupPointId]
        );
    }

    public static function pickupPointNotFound(string $pickupPointId): self
    {
        return new self(
            "Orlen Paczka pickup point not found: {$pickupPointId}",
            404,
            context: ['pickup_point_id' => $pickupPointId]
        );
    }

    public static function labelGenerationFailed(string $trackingNumber, string $reason = ''): self
    {
        $message = "Orlen Paczka label generation failed for {$trackingNumber}";
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            $message,
            500,
            context: ['tracking_number' => $trackingNumber, 'reason' => $reason]
        );
    }

    public static function serviceNotAvailable(string $service, string $reason = ''): self
    {
        $message = "Orlen Paczka service '{$service}' not available";
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            $message,
            400,
            context: ['service' => $service, 'reason' => $reason]
        );
    }
}