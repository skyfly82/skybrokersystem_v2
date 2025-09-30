<?php

declare(strict_types=1);

namespace App\Courier\Pocztex\Exception;

use App\Courier\Exception\CourierException;
use App\Courier\Enum\CourierType;

/**
 * Pocztex specific exception
 */
class PocztexException extends CourierException
{
    private function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous, CourierType::POCZTEX, $context);
    }

    public static function authenticationFailed(string $reason = 'Authentication failed'): self
    {
        return new self(
            'Pocztex authentication failed: ' . $reason,
            401,
            context: ['reason' => $reason]
        );
    }

    public static function shipmentCreationFailed(string $reason): self
    {
        return new self(
            'Pocztex shipment creation failed: ' . $reason,
            400,
            context: ['reason' => $reason]
        );
    }

    public static function trackingNotFound(string $trackingNumber): self
    {
        return new self(
            "Pocztex tracking not found for number: {$trackingNumber}",
            404,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    public static function validationError(string $message, array $errors = []): self
    {
        return new self(
            'Pocztex validation error: ' . $message,
            422,
            context: ['validation_errors' => $errors]
        );
    }

    public static function apiError(string $message, int $statusCode = 500): self
    {
        return new self(
            'Pocztex API error: ' . $message,
            $statusCode,
            context: ['http_status' => $statusCode]
        );
    }

    public static function apiRateLimit(int $retryAfter = null): self
    {
        $message = 'Pocztex API rate limit exceeded';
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
            "Pocztex invalid package weight: {$weight}kg. Must be between 0.1kg and 30kg",
            422,
            context: ['weight' => $weight, 'max_weight' => 30.0]
        );
    }

    public static function domesticOnly(): self
    {
        return new self(
            'Pocztex only supports domestic (Poland) shipments',
            400,
            context: ['supported_countries' => ['PL']]
        );
    }

    public static function serviceNotAvailable(string $service, string $reason = ''): self
    {
        $message = "Pocztex service '{$service}' not available";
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
        $message = "Pocztex invalid address field '{$field}'";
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
        $message = "Pocztex label generation failed for {$trackingNumber}";
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            $message,
            500,
            context: ['tracking_number' => $trackingNumber, 'reason' => $reason]
        );
    }

    public static function invalidTrackingFormat(string $trackingNumber): self
    {
        return new self(
            "Invalid Pocztex tracking number format: {$trackingNumber}",
            422,
            context: ['tracking_number' => $trackingNumber, 'expected_format' => '13-16 alphanumeric characters']
        );
    }
}