<?php

declare(strict_types=1);

namespace App\Courier\Exception;

use App\Courier\Enum\CourierType;

/**
 * Base courier exception
 */
class CourierException extends \Exception
{
    public function __construct(
        string $message,
        int $code = 0,
        ?\Throwable $previous = null,
        private readonly ?CourierType $courierType = null,
        private readonly array $context = []
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getCourierType(): ?CourierType
    {
        return $this->courierType;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Create authentication exception
     */
    public static function authenticationFailed(
        CourierType $courierType,
        string $reason = 'Authentication failed',
        ?\Throwable $previous = null
    ): self {
        return new self(
            message: sprintf('Authentication failed for %s: %s', $courierType->getDisplayName(), $reason),
            code: 401,
            previous: $previous,
            courierType: $courierType,
            context: ['reason' => $reason]
        );
    }

    /**
     * Create API communication exception
     */
    public static function apiError(
        CourierType $courierType,
        string $message,
        int $httpStatusCode = 0,
        ?\Throwable $previous = null,
        array $context = []
    ): self {
        return new self(
            message: sprintf('%s API error: %s', $courierType->getDisplayName(), $message),
            code: $httpStatusCode,
            previous: $previous,
            courierType: $courierType,
            context: $context
        );
    }

    /**
     * Create validation exception
     */
    public static function validationError(
        string $message,
        array $validationErrors = [],
        ?CourierType $courierType = null
    ): self {
        return new self(
            message: 'Validation error: ' . $message,
            code: 422,
            courierType: $courierType,
            context: ['validation_errors' => $validationErrors]
        );
    }

    /**
     * Create service unavailable exception
     */
    public static function serviceUnavailable(
        CourierType $courierType,
        string $reason = 'Service temporarily unavailable'
    ): self {
        return new self(
            message: sprintf('%s service unavailable: %s', $courierType->getDisplayName(), $reason),
            code: 503,
            courierType: $courierType,
            context: ['reason' => $reason]
        );
    }

    /**
     * Create not implemented exception
     */
    public static function notImplemented(
        CourierType $courierType,
        string $feature
    ): self {
        return new self(
            message: sprintf('Feature "%s" is not implemented for %s', $feature, $courierType->getDisplayName()),
            code: 501,
            courierType: $courierType,
            context: ['feature' => $feature]
        );
    }

    /**
     * Create no rates found exception
     */
    public static function noRatesFound(
        CourierType $courierType,
        array $context = []
    ): self {
        return new self(
            message: sprintf('No shipping rates found for %s', $courierType->getDisplayName()),
            code: 404,
            courierType: $courierType,
            context: $context
        );
    }

    /**
     * Create pickup point not found exception
     */
    public static function pickupPointNotFound(
        CourierType $courierType,
        string $pickupPointId
    ): self {
        return new self(
            message: sprintf('Pickup point "%s" not found for %s', $pickupPointId, $courierType->getDisplayName()),
            code: 404,
            courierType: $courierType,
            context: ['pickup_point_id' => $pickupPointId]
        );
    }

    /**
     * Create rate limit exceeded exception
     */
    public static function rateLimitExceeded(
        CourierType $courierType,
        ?int $retryAfter = null
    ): self {
        $message = sprintf('Rate limit exceeded for %s', $courierType->getDisplayName());
        if ($retryAfter) {
            $message .= sprintf('. Retry after %d seconds', $retryAfter);
        }

        return new self(
            message: $message,
            code: 429,
            courierType: $courierType,
            context: ['retry_after' => $retryAfter]
        );
    }

    /**
     * Create timeout exception
     */
    public static function timeout(
        CourierType $courierType,
        string $operation,
        int $timeoutSeconds
    ): self {
        return new self(
            message: sprintf('%s operation "%s" timed out after %d seconds',
                $courierType->getDisplayName(), $operation, $timeoutSeconds),
            code: 408,
            courierType: $courierType,
            context: ['operation' => $operation, 'timeout' => $timeoutSeconds]
        );
    }

    /**
     * Create service not implemented exception
     */
    public static function serviceNotImplemented(CourierType $courierType): self
    {
        return new self(
            message: sprintf('Service implementation not found for %s', $courierType->getDisplayName()),
            code: 501,
            courierType: $courierType,
            context: ['courier_type' => $courierType->value]
        );
    }

    /**
     * Create invalid service implementation exception
     */
    public static function invalidServiceImplementation(CourierType $courierType, string $serviceClass): self
    {
        return new self(
            message: sprintf('Invalid service implementation for %s: %s does not implement CourierIntegrationInterface',
                $courierType->getDisplayName(), $serviceClass),
            code: 500,
            courierType: $courierType,
            context: ['service_class' => $serviceClass]
        );
    }

    /**
     * Create service creation failed exception
     */
    public static function serviceCreationFailed(CourierType $courierType, string $reason): self
    {
        return new self(
            message: sprintf('Failed to create service for %s: %s', $courierType->getDisplayName(), $reason),
            code: 500,
            courierType: $courierType,
            context: ['reason' => $reason]
        );
    }

    /**
     * Create unknown courier type exception
     */
    public static function unknownCourierType(CourierType $courierType): self
    {
        return new self(
            message: sprintf('Unknown courier type: %s', $courierType->value),
            code: 400,
            courierType: $courierType,
            context: ['courier_type' => $courierType->value]
        );
    }

    /**
     * Create service not instantiable exception
     */
    public static function serviceNotInstantiable(CourierType $courierType, string $serviceClass): self
    {
        return new self(
            message: sprintf('Service class %s for %s is not instantiable',
                $serviceClass, $courierType->getDisplayName()),
            code: 500,
            courierType: $courierType,
            context: ['service_class' => $serviceClass]
        );
    }

    /**
     * Create service dependencies not resolved exception
     */
    public static function serviceDependenciesNotResolved(CourierType $courierType, string $serviceClass): self
    {
        return new self(
            message: sprintf('Cannot resolve dependencies for service %s (%s)',
                $serviceClass, $courierType->getDisplayName()),
            code: 500,
            courierType: $courierType,
            context: ['service_class' => $serviceClass]
        );
    }
}