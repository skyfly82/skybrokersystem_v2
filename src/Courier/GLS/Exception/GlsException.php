<?php

declare(strict_types=1);

namespace App\Courier\GLS\Exception;

use App\Courier\Exception\CourierException;
use App\Courier\Enum\CourierType;

/**
 * GLS specific exception
 */
class GlsException extends CourierException
{
    private function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous, CourierType::GLS, $context);
    }

    public static function authenticationFailed(string $reason = 'Authentication failed'): self
    {
        return new self(
            'GLS authentication failed: ' . $reason,
            401,
            context: ['reason' => $reason]
        );
    }

    public static function shipmentCreationFailed(string $reason): self
    {
        return new self(
            'GLS shipment creation failed: ' . $reason,
            400,
            context: ['reason' => $reason]
        );
    }

    public static function trackingNotFound(string $trackingNumber): self
    {
        return new self(
            "GLS tracking not found for number: {$trackingNumber}",
            404,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    public static function validationError(string $message, array $errors = []): self
    {
        return new self(
            'GLS validation error: ' . $message,
            422,
            context: ['validation_errors' => $errors]
        );
    }

    public static function apiError(string $message, int $statusCode = 500): self
    {
        return new self(
            'GLS API error: ' . $message,
            $statusCode,
            context: ['http_status' => $statusCode]
        );
    }

    public static function apiRateLimit(int $retryAfter = null): self
    {
        $message = 'GLS API rate limit exceeded';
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
            "GLS invalid package weight: {$weight}kg. Must be between 0.1kg and 40kg",
            422,
            context: ['weight' => $weight, 'max_weight' => 40.0]
        );
    }

    public static function serviceNotAvailable(string $service, string $reason = ''): self
    {
        $message = "GLS service '{$service}' not available";
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            $message,
            400,
            context: ['service' => $service, 'reason' => $reason]
        );
    }

    public static function invalidAddress(string $field, string $reason = ''): self
    {
        $message = "GLS invalid address field '{$field}'";
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            $message,
            422,
            context: ['invalid_field' => $field, 'reason' => $reason]
        );
    }

    public static function labelGenerationFailed(string $trackingNumber, string $reason = ''): self
    {
        $message = "GLS label generation failed for {$trackingNumber}";
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            $message,
            500,
            context: ['tracking_number' => $trackingNumber, 'reason' => $reason]
        );
    }

    public static function countryNotSupported(string $countryCode): self
    {
        return new self(
            "GLS does not support delivery to country: {$countryCode}",
            400,
            context: ['country_code' => $countryCode]
        );
    }
}