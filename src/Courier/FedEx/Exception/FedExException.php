<?php

declare(strict_types=1);

namespace App\Courier\FedEx\Exception;

use App\Courier\Exception\CourierException;
use App\Courier\Enum\CourierType;

/**
 * FedEx specific exception
 */
class FedExException extends CourierException
{
    private function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous, CourierType::FEDEX, $context);
    }

    public static function authenticationFailed(string $reason = 'Authentication failed'): self
    {
        return new self(
            'FedEx authentication failed: ' . $reason,
            401,
            context: ['reason' => $reason]
        );
    }

    public static function shipmentCreationFailed(string $reason): self
    {
        return new self(
            'FedEx shipment creation failed: ' . $reason,
            400,
            context: ['reason' => $reason]
        );
    }

    public static function trackingNotFound(string $trackingNumber): self
    {
        return new self(
            "FedEx tracking not found for number: {$trackingNumber}",
            404,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    public static function validationError(string $message, array $errors = []): self
    {
        return new self(
            'FedEx validation error: ' . $message,
            422,
            context: ['validation_errors' => $errors]
        );
    }

    public static function apiError(string $message, int $statusCode = 500): self
    {
        return new self(
            'FedEx API error: ' . $message,
            $statusCode,
            context: ['http_status' => $statusCode]
        );
    }

    public static function apiRateLimit(int $retryAfter = null): self
    {
        $message = 'FedEx API rate limit exceeded';
        if ($retryAfter) {
            $message .= ". Retry after {$retryAfter} seconds";
        }

        return new self(
            $message,
            429,
            context: ['retry_after' => $retryAfter]
        );
    }

    public static function labelGenerationFailed(string $trackingNumber, string $reason = ''): self
    {
        $message = "FedEx label generation failed for {$trackingNumber}";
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