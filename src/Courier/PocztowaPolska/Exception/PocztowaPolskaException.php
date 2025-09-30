<?php

declare(strict_types=1);

namespace App\Courier\PocztowaPolska\Exception;

use App\Courier\Exception\CourierException;
use App\Courier\Enum\CourierType;

/**
 * Poczta Polska specific exception
 */
class PocztowaPolskaException extends CourierException
{
    private function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous, CourierType::POCZTA_POLSKA, $context);
    }

    public static function authenticationFailed(string $reason = 'Authentication failed'): self
    {
        return new self(
            'Poczta Polska authentication failed: ' . $reason,
            401,
            context: ['reason' => $reason]
        );
    }

    public static function shipmentCreationFailed(string $reason): self
    {
        return new self(
            'Poczta Polska shipment creation failed: ' . $reason,
            400,
            context: ['reason' => $reason]
        );
    }

    public static function trackingNotFound(string $trackingNumber): self
    {
        return new self(
            "Poczta Polska tracking not found for number: {$trackingNumber}",
            404,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    public static function validationError(string $message, array $errors = []): self
    {
        return new self(
            'Poczta Polska validation error: ' . $message,
            422,
            context: ['validation_errors' => $errors]
        );
    }

    public static function apiError(string $message, int $statusCode = 500): self
    {
        return new self(
            'Poczta Polska API error: ' . $message,
            $statusCode,
            context: ['http_status' => $statusCode]
        );
    }

    public static function apiRateLimit(int $retryAfter = null): self
    {
        $message = 'Poczta Polska API rate limit exceeded';
        if ($retryAfter) {
            $message .= ". Retry after {$retryAfter} seconds";
        }

        return new self(
            $message,
            429,
            context: ['retry_after' => $retryAfter]
        );
    }

    public static function serviceNotAvailable(string $service, string $reason = ''): self
    {
        $message = "Poczta Polska service '{$service}' not available";
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            $message,
            400,
            context: ['service' => $service, 'reason' => $reason]
        );
    }

    public static function invalidWeight(float $weight): self
    {
        return new self(
            "Poczta Polska invalid package weight: {$weight}kg. Must be between 0.1kg and 30kg",
            422,
            context: ['weight' => $weight, 'max_weight' => 30.0]
        );
    }

    public static function domesticOnly(): self
    {
        return new self(
            'Poczta Polska only supports domestic (Poland) shipments',
            400,
            context: ['supported_countries' => ['PL']]
        );
    }

    public static function invalidPostalCode(string $postalCode): self
    {
        return new self(
            "Invalid Polish postal code: {$postalCode}. Expected format: XX-XXX",
            422,
            context: ['postal_code' => $postalCode, 'expected_format' => 'XX-XXX']
        );
    }

    public static function labelGenerationFailed(string $trackingNumber, string $reason = ''): self
    {
        $message = "Poczta Polska label generation failed for {$trackingNumber}";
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