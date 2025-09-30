<?php

declare(strict_types=1);

namespace App\Courier\DPD\Exception;

use App\Courier\Exception\CourierException;
use App\Courier\Enum\CourierType;

/**
 * DPD specific exception
 */
class DpdException extends CourierException
{
    private function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous, CourierType::DPD, $context);
    }

    public static function authenticationFailed(string $reason = 'Authentication failed'): self
    {
        return new self(
            'DPD authentication failed: ' . $reason,
            401,
            context: ['reason' => $reason]
        );
    }

    public static function shipmentCreationFailed(string $reason): self
    {
        return new self(
            'DPD shipment creation failed: ' . $reason,
            400,
            context: ['reason' => $reason]
        );
    }

    public static function trackingNotFound(string $trackingNumber): self
    {
        return new self(
            "DPD tracking not found for number: {$trackingNumber}",
            404,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    public static function validationError(string $message, array $errors = []): self
    {
        return new self(
            'DPD validation error: ' . $message,
            422,
            context: ['validation_errors' => $errors]
        );
    }

    public static function apiError(string $message, int $statusCode = 500): self
    {
        return new self(
            'DPD API error: ' . $message,
            $statusCode,
            context: ['http_status' => $statusCode]
        );
    }

    public static function apiRateLimit(int $retryAfter = null): self
    {
        $message = 'DPD API rate limit exceeded';
        if ($retryAfter) {
            $message .= ". Retry after {$retryAfter} seconds";
        }

        return new self(
            $message,
            429,
            context: ['retry_after' => $retryAfter]
        );
    }

    public static function sessionExpired(): self
    {
        return new self(
            'DPD session expired, re-authentication required',
            401,
            context: ['reason' => 'session_expired']
        );
    }

    public static function invalidWeight(float $weight): self
    {
        return new self(
            "DPD invalid package weight: {$weight}kg. Must be between 0.1kg and 31.5kg",
            422,
            context: ['weight' => $weight, 'max_weight' => 31.5]
        );
    }

    public static function invalidAddress(string $field): self
    {
        return new self(
            "DPD invalid address field: {$field}",
            422,
            context: ['invalid_field' => $field]
        );
    }

    public static function serviceNotAvailable(string $service, string $reason = ''): self
    {
        $message = "DPD service '{$service}' not available";
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            $message,
            400,
            context: ['service' => $service, 'reason' => $reason]
        );
    }

    public static function labelGenerationFailed(string $trackingNumber, string $reason = ''): self
    {
        $message = "DPD label generation failed for {$trackingNumber}";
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