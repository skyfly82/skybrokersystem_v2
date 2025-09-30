<?php

declare(strict_types=1);

namespace App\Courier\BliskaPaczka\Exception;

use App\Courier\Exception\CourierException;
use App\Courier\Enum\CourierType;

/**
 * Bliska Paczka specific exception
 */
class BliskaPaczkaException extends CourierException
{
    private function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous, CourierType::BLISKAPACZKA, $context);
    }

    public static function authenticationFailed(string $reason = 'Authentication failed'): self
    {
        return new self(
            'Bliska Paczka authentication failed: ' . $reason,
            401,
            context: ['reason' => $reason]
        );
    }

    public static function shipmentCreationFailed(string $reason): self
    {
        return new self(
            'Bliska Paczka shipment creation failed: ' . $reason,
            400,
            context: ['reason' => $reason]
        );
    }

    public static function trackingNotFound(string $trackingNumber): self
    {
        return new self(
            "Bliska Paczka tracking not found for number: {$trackingNumber}",
            404,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    public static function validationError(string $message, array $errors = []): self
    {
        return new self(
            'Bliska Paczka validation error: ' . $message,
            422,
            context: ['validation_errors' => $errors]
        );
    }

    public static function apiError(string $message, int $statusCode = 500): self
    {
        return new self(
            'Bliska Paczka API error: ' . $message,
            $statusCode,
            context: ['http_status' => $statusCode]
        );
    }

    public static function apiRateLimit(int $retryAfter = null): self
    {
        $message = 'Bliska Paczka API rate limit exceeded';
        if ($retryAfter) {
            $message .= ". Retry after {$retryAfter} seconds";
        }

        return new self(
            $message,
            429,
            context: ['retry_after' => $retryAfter]
        );
    }

    public static function domesticOnly(): self
    {
        return new self(
            'Bliska Paczka only supports domestic (Poland) shipments',
            400,
            context: ['supported_countries' => ['PL']]
        );
    }

    public static function pickupPointRequired(): self
    {
        return new self(
            'Pickup point ID is required for Bliska Paczka shipments',
            422,
            context: ['required_field' => 'pickup_point_id']
        );
    }

    public static function invalidPickupPoint(string $pickupPointId): self
    {
        return new self(
            "Invalid Bliska Paczka pickup point: {$pickupPointId}",
            422,
            context: ['pickup_point_id' => $pickupPointId]
        );
    }

    public static function labelGenerationFailed(string $trackingNumber, string $reason = ''): self
    {
        $message = "Bliska Paczka label generation failed for {$trackingNumber}";
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            $message,
            500,
            context: ['tracking_number' => $trackingNumber, 'reason' => $reason]
        );
    }
}