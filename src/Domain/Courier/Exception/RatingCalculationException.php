<?php

declare(strict_types=1);

namespace App\Domain\Courier\Exception;

/**
 * Exception thrown when rating calculation fails
 * Migrated from CakePHP rating patterns with modern error handling
 */
class RatingCalculationException extends CourierIntegrationException
{
    public const CODE_INVALID_ORIGIN = 3001;
    public const CODE_INVALID_DESTINATION = 3002;
    public const CODE_INVALID_PARCEL_DIMENSIONS = 3003;
    public const CODE_INVALID_PARCEL_WEIGHT = 3004;
    public const CODE_SERVICE_UNAVAILABLE = 3005;
    public const CODE_ROUTE_NOT_SUPPORTED = 3006;
    public const CODE_POSTAL_CODE_INVALID = 3007;
    public const CODE_PARCEL_TOO_LARGE = 3008;
    public const CODE_PARCEL_TOO_HEAVY = 3009;
    public const CODE_INVALID_SERVICE_TYPE = 3010;
    public const CODE_RATING_API_ERROR = 3011;
    public const CODE_NO_RATES_AVAILABLE = 3012;

    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        private ?array $requestData = null,
        private ?string $serviceCode = null,
        private ?array $context = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Create exception for invalid origin address
     */
    public static function invalidOrigin(array $addressErrors): self
    {
        return new self(
            message: "Invalid origin address: " . implode(', ', $addressErrors),
            code: self::CODE_INVALID_ORIGIN,
            context: ['address_errors' => $addressErrors]
        );
    }

    /**
     * Create exception for invalid destination address
     */
    public static function invalidDestination(array $addressErrors): self
    {
        return new self(
            message: "Invalid destination address: " . implode(', ', $addressErrors),
            code: self::CODE_INVALID_DESTINATION,
            context: ['address_errors' => $addressErrors]
        );
    }

    /**
     * Create exception for invalid parcel dimensions
     */
    public static function invalidParcelDimensions(float $length, float $width, float $height): self
    {
        return new self(
            message: "Invalid parcel dimensions: {$length}x{$width}x{$height} cm",
            code: self::CODE_INVALID_PARCEL_DIMENSIONS,
            context: [
                'length' => $length,
                'width' => $width,
                'height' => $height
            ]
        );
    }

    /**
     * Create exception for invalid parcel weight
     */
    public static function invalidParcelWeight(float $weight): self
    {
        return new self(
            message: "Invalid parcel weight: {$weight} kg",
            code: self::CODE_INVALID_PARCEL_WEIGHT,
            context: ['weight' => $weight]
        );
    }

    /**
     * Create exception for service unavailable
     */
    public static function serviceUnavailable(string $serviceCode, string $reason = ''): self
    {
        $message = "Service '{$serviceCode}' is unavailable";
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            message: $message,
            code: self::CODE_SERVICE_UNAVAILABLE,
            serviceCode: $serviceCode,
            context: [
                'service_code' => $serviceCode,
                'reason' => $reason
            ]
        );
    }

    /**
     * Create exception for unsupported route
     */
    public static function routeNotSupported(string $originCountry, string $destinationCountry): self
    {
        return new self(
            message: "Route not supported: {$originCountry} to {$destinationCountry}",
            code: self::CODE_ROUTE_NOT_SUPPORTED,
            context: [
                'origin_country' => $originCountry,
                'destination_country' => $destinationCountry
            ]
        );
    }

    /**
     * Create exception for invalid postal code
     */
    public static function invalidPostalCode(string $postalCode, string $country): self
    {
        return new self(
            message: "Invalid postal code '{$postalCode}' for country '{$country}'",
            code: self::CODE_POSTAL_CODE_INVALID,
            context: [
                'postal_code' => $postalCode,
                'country' => $country
            ]
        );
    }

    /**
     * Create exception for parcel too large
     */
    public static function parcelTooLarge(array $dimensions, array $maxDimensions): self
    {
        $current = "{$dimensions['length']}x{$dimensions['width']}x{$dimensions['height']} cm";
        $max = "{$maxDimensions['length']}x{$maxDimensions['width']}x{$maxDimensions['height']} cm";

        return new self(
            message: "Parcel too large: {$current}. Maximum allowed: {$max}",
            code: self::CODE_PARCEL_TOO_LARGE,
            context: [
                'current_dimensions' => $dimensions,
                'max_dimensions' => $maxDimensions
            ]
        );
    }

    /**
     * Create exception for parcel too heavy
     */
    public static function parcelTooHeavy(float $weight, float $maxWeight): self
    {
        return new self(
            message: "Parcel too heavy: {$weight} kg. Maximum allowed: {$maxWeight} kg",
            code: self::CODE_PARCEL_TOO_HEAVY,
            context: [
                'current_weight' => $weight,
                'max_weight' => $maxWeight
            ]
        );
    }

    /**
     * Create exception for invalid service type
     */
    public static function invalidServiceType(string $serviceType, array $availableServices): self
    {
        $available = implode(', ', $availableServices);

        return new self(
            message: "Invalid service type '{$serviceType}'. Available services: {$available}",
            code: self::CODE_INVALID_SERVICE_TYPE,
            serviceCode: $serviceType,
            context: [
                'requested_service' => $serviceType,
                'available_services' => $availableServices
            ]
        );
    }

    /**
     * Create exception for rating API error
     */
    public static function ratingApiError(string $apiError, int $httpCode = 0): self
    {
        return new self(
            message: "Rating API error: {$apiError}",
            code: self::CODE_RATING_API_ERROR,
            context: [
                'api_error' => $apiError,
                'http_code' => $httpCode
            ]
        );
    }

    /**
     * Create exception for no rates available
     */
    public static function noRatesAvailable(string $reason = ''): self
    {
        $message = 'No shipping rates available';
        if ($reason) {
            $message .= ": {$reason}";
        }

        return new self(
            message: $message,
            code: self::CODE_NO_RATES_AVAILABLE,
            context: ['reason' => $reason]
        );
    }

    /**
     * Get request data that caused the error
     */
    public function getRequestData(): ?array
    {
        return $this->requestData;
    }

    /**
     * Get service code
     */
    public function getServiceCode(): ?string
    {
        return $this->serviceCode;
    }

    /**
     * Get additional context
     */
    public function getContext(): ?array
    {
        return $this->context;
    }

    /**
     * Check if error is recoverable
     */
    public function isRecoverable(): bool
    {
        return match($this->getCode()) {
            self::CODE_RATING_API_ERROR => true,
            self::CODE_SERVICE_UNAVAILABLE => true,
            default => false,
        };
    }

    /**
     * Check if request should be retried with different parameters
     */
    public function shouldRetryWithDifferentParams(): bool
    {
        return match($this->getCode()) {
            self::CODE_SERVICE_UNAVAILABLE => true,
            self::CODE_INVALID_SERVICE_TYPE => true,
            default => false,
        };
    }

    /**
     * Get suggested action for the error
     */
    public function getSuggestedAction(): string
    {
        return match($this->getCode()) {
            self::CODE_INVALID_ORIGIN => 'Verify origin address details and postal code',
            self::CODE_INVALID_DESTINATION => 'Verify destination address details and postal code',
            self::CODE_INVALID_PARCEL_DIMENSIONS => 'Check parcel dimensions are positive and reasonable',
            self::CODE_INVALID_PARCEL_WEIGHT => 'Check parcel weight is positive',
            self::CODE_SERVICE_UNAVAILABLE => 'Try a different service type or check service availability',
            self::CODE_ROUTE_NOT_SUPPORTED => 'This shipping route is not supported by the courier',
            self::CODE_POSTAL_CODE_INVALID => 'Verify postal code format for the country',
            self::CODE_PARCEL_TOO_LARGE => 'Reduce parcel dimensions or use freight shipping',
            self::CODE_PARCEL_TOO_HEAVY => 'Reduce parcel weight or use freight shipping',
            self::CODE_INVALID_SERVICE_TYPE => 'Use one of the available service types',
            self::CODE_RATING_API_ERROR => 'Retry the request or contact courier support',
            self::CODE_NO_RATES_AVAILABLE => 'Check service availability or try different parameters',
            default => 'Review request parameters and try again',
        };
    }

    /**
     * Get error details for logging
     */
    public function getErrorDetails(): array
    {
        return [
            'exception_type' => 'RatingCalculationException',
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
            'service_code' => $this->serviceCode,
            'request_data' => $this->requestData,
            'context' => $this->context,
            'is_recoverable' => $this->isRecoverable(),
            'should_retry_with_different_params' => $this->shouldRetryWithDifferentParams(),
            'suggested_action' => $this->getSuggestedAction(),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
        ];
    }
}