<?php

declare(strict_types=1);

namespace App\Courier\TNT\Exception;

use App\Courier\Exception\CourierException;
use App\Courier\Enum\CourierType;

/**
 * TNT specific exception
 */
class TntException extends CourierException
{
    private function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous, CourierType::TNT, $context);
    }

    public static function authenticationFailed(string $reason = 'Authentication failed'): self
    {
        return new self(
            'TNT authentication failed: ' . $reason,
            401,
            context: ['reason' => $reason]
        );
    }

    public static function shipmentCreationFailed(string $reason): self
    {
        return new self(
            'TNT shipment creation failed: ' . $reason,
            400,
            context: ['reason' => $reason]
        );
    }

    public static function trackingNotFound(string $trackingNumber): self
    {
        return new self(
            "TNT tracking not found for number: {$trackingNumber}",
            404,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    public static function validationError(string $message, array $errors = []): self
    {
        return new self(
            'TNT validation error: ' . $message,
            422,
            context: ['validation_errors' => $errors]
        );
    }

    public static function apiError(string $message, int $statusCode = 500): self
    {
        return new self(
            'TNT API error: ' . $message,
            $statusCode,
            context: ['http_status' => $statusCode]
        );
    }

    public static function apiRateLimit(int $retryAfter = null): self
    {
        $message = 'TNT API rate limit exceeded';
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
        $message = "TNT label generation failed for {$trackingNumber}";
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