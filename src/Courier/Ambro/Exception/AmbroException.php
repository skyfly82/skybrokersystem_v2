<?php

declare(strict_types=1);

namespace App\Courier\Ambro\Exception;

use App\Courier\Exception\CourierException;
use App\Courier\Enum\CourierType;

/**
 * Ambro specific exception
 */
class AmbroException extends CourierException
{
    private function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous, CourierType::AMBRO, $context);
    }

    public static function authenticationFailed(
        CourierType $courierType = CourierType::AMBRO,
        string $reason = 'Authentication failed',
        ?\Throwable $previous = null
    ): self {
        return new self(
            'Ambro authentication failed: ' . $reason,
            401,
            $previous,
            ['reason' => $reason]
        );
    }

    public static function shipmentCreationFailed(string $reason): self
    {
        return new self(
            'Ambro shipment creation failed: ' . $reason,
            400,
            context: ['reason' => $reason]
        );
    }

    public static function trackingNotFound(string $trackingNumber): self
    {
        return new self(
            "Ambro tracking not found for number: {$trackingNumber}",
            404,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    public static function validationError(
        string $message,
        array $validationErrors = [],
        ?CourierType $courierType = CourierType::AMBRO
    ): self {
        return new self(
            'Ambro validation error: ' . $message,
            422,
            null,
            ['validation_errors' => $validationErrors]
        );
    }

    public static function apiError(
        CourierType $courierType = CourierType::AMBRO,
        string $message = '',
        int $httpStatusCode = 0,
        ?\Throwable $previous = null,
        array $context = []
    ): self {
        return new self(
            'Ambro API error: ' . $message,
            $httpStatusCode,
            $previous,
            array_merge(['http_status' => $httpStatusCode], $context)
        );
    }

    public static function apiRateLimit(int $retryAfter = null): self
    {
        $message = 'Ambro API rate limit exceeded';
        if ($retryAfter) {
            $message .= ". Retry after {$retryAfter} seconds";
        }

        return new self(
            $message,
            429,
            context: ['retry_after' => $retryAfter]
        );
    }

    public static function countryNotSupported(string $countryCode): self
    {
        return new self(
            "Ambro does not support delivery to country: {$countryCode}",
            400,
            context: ['country_code' => $countryCode, 'supported_countries' => ['PL', 'DE', 'CZ', 'SK', 'AT', 'HU']]
        );
    }

    public static function labelGenerationFailed(string $trackingNumber, string $reason = ''): self
    {
        $message = "Ambro label generation failed for {$trackingNumber}";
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