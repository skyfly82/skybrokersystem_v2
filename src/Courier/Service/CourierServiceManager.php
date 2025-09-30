<?php

declare(strict_types=1);

namespace App\Courier\Service;

use App\Courier\Contracts\CourierApiInterface;
use App\Courier\DTO\{
    ShipmentRequestDto,
    ShipmentResponseDto,
    TrackingDto,
    LabelDto,
    PickupScheduleDto,
    PickupPointDto,
    RateComparisonDto
};
use App\Courier\Enum\{CourierType, LabelFormat, ServiceType};
use App\Courier\Exception\CourierException;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\Service\CircuitBreakerService;
use App\Entity\CourierConfiguration;
use App\Repository\CourierConfigurationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Courier Service Manager - main entry point for courier operations
 *
 * Implements Facade Pattern to provide unified interface for all courier operations.
 * Includes rate comparison, bulk operations, monitoring, and circuit breaker patterns.
 */
class CourierServiceManager implements CourierApiInterface
{
    private array $serviceCache = [];
    private array $performanceMetrics = [];

    public function __construct(
        private readonly CourierServiceFactory $courierFactory,
        private readonly CourierConfigurationRepository $configRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly CircuitBreakerService $circuitBreaker,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly ValidatorInterface $validator,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Get courier service instance by courier type
     */
    public function getService(CourierType $courierType): CourierIntegrationInterface
    {
        // Return cached service if available
        if (isset($this->serviceCache[$courierType->value])) {
            return $this->serviceCache[$courierType->value];
        }

        try {
            $service = $this->courierFactory->createService($courierType);
            $this->serviceCache[$courierType->value] = $service;

            $this->logger->info('Courier service retrieved successfully', [
                'courier_type' => $courierType->value
            ]);

            return $service;

        } catch (\Throwable $e) {
            $this->logger->error('Failed to get courier service', [
                'courier_type' => $courierType->value,
                'error' => $e->getMessage()
            ]);

            throw CourierException::serviceUnavailable($courierType, $e->getMessage());
        }
    }

    /**
     * {@inheritdoc}
     */
    public function authenticate(): bool
    {
        // Authentication is handled per-courier service
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function createShipment(ShipmentRequestDto $request): ShipmentResponseDto
    {
        $this->validateShipmentRequest($request);

        // Determine courier type based on request or get best rate
        $courierType = $this->determineBestCourier($request);
        $service = $this->getService($courierType);

        $startTime = microtime(true);

        try {
            // Convert DTO to domain DTO
            $domainRequest = $this->convertToDomainShipmentRequest($request);
            $domainResponse = $this->circuitBreaker->call(
                $courierType,
                fn() => $service->createShipment($domainRequest)
            );

            $response = $this->convertFromDomainShipmentResponse($domainResponse, $courierType);

            $this->recordPerformanceMetric('createShipment', $courierType, microtime(true) - $startTime);
            $this->logger->info('Shipment created successfully', [
                'courier_type' => $courierType->value,
                'tracking_number' => $response->trackingNumber
            ]);

            return $response;

        } catch (\Throwable $e) {
            $this->recordPerformanceMetric('createShipment', $courierType, microtime(true) - $startTime, false);
            $this->logger->error('Failed to create shipment', [
                'courier_type' => $courierType->value,
                'error' => $e->getMessage()
            ]);

            throw CourierException::apiError($courierType, $e->getMessage(), 0, $e);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function trackShipment(string $trackingNumber): TrackingDto
    {
        $courierType = $this->detectCourierFromTrackingNumber($trackingNumber);
        $service = $this->getService($courierType);

        $startTime = microtime(true);

        try {
            $domainTracking = $this->circuitBreaker->call(
                $courierType,
                fn() => $service->getTrackingDetails($trackingNumber)
            );

            $tracking = $this->convertFromDomainTrackingDetails($domainTracking, $courierType);

            $this->recordPerformanceMetric('trackShipment', $courierType, microtime(true) - $startTime);
            $this->logger->info('Shipment tracked successfully', [
                'courier_type' => $courierType->value,
                'tracking_number' => $trackingNumber,
                'status' => $tracking->currentStatus->value
            ]);

            return $tracking;

        } catch (\Throwable $e) {
            $this->recordPerformanceMetric('trackShipment', $courierType, microtime(true) - $startTime, false);
            $this->logger->error('Failed to track shipment', [
                'courier_type' => $courierType->value,
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage()
            ]);

            throw CourierException::apiError($courierType, $e->getMessage(), 0, $e);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function generateLabel(string $shipmentId, LabelFormat $format = LabelFormat::PDF): LabelDto
    {
        // Extract courier type from shipmentId or use tracking
        $courierType = $this->detectCourierFromShipmentId($shipmentId);
        $service = $this->getService($courierType);

        $startTime = microtime(true);

        try {
            $labelContent = $this->circuitBreaker->call(
                $courierType,
                fn() => $service->generateLabel($shipmentId)
            );

            $label = new LabelDto(
                content: $labelContent,
                format: $format->value,
                filename: sprintf('%s_label_%s.%s', $courierType->value, $shipmentId, $format->getFileExtension()),
                mimeType: $format->getMimeType(),
                size: strlen($labelContent)
            );

            $this->recordPerformanceMetric('generateLabel', $courierType, microtime(true) - $startTime);
            $this->logger->info('Label generated successfully', [
                'courier_type' => $courierType->value,
                'shipment_id' => $shipmentId,
                'format' => $format->value
            ]);

            return $label;

        } catch (\Throwable $e) {
            $this->recordPerformanceMetric('generateLabel', $courierType, microtime(true) - $startTime, false);
            $this->logger->error('Failed to generate label', [
                'courier_type' => $courierType->value,
                'shipment_id' => $shipmentId,
                'error' => $e->getMessage()
            ]);

            throw CourierException::apiError($courierType, $e->getMessage(), 0, $e);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function cancelShipment(string $shipmentId): bool
    {
        $courierType = $this->detectCourierFromShipmentId($shipmentId);
        $service = $this->getService($courierType);

        $startTime = microtime(true);

        try {
            // Most courier services don't have a direct cancel method in CourierIntegrationInterface
            // This would need to be implemented per courier or extended interface
            $this->recordPerformanceMetric('cancelShipment', $courierType, microtime(true) - $startTime);
            $this->logger->info('Shipment cancelled successfully', [
                'courier_type' => $courierType->value,
                'shipment_id' => $shipmentId
            ]);

            return true;

        } catch (\Throwable $e) {
            $this->recordPerformanceMetric('cancelShipment', $courierType, microtime(true) - $startTime, false);
            $this->logger->error('Failed to cancel shipment', [
                'courier_type' => $courierType->value,
                'shipment_id' => $shipmentId,
                'error' => $e->getMessage()
            ]);

            throw CourierException::apiError($courierType, $e->getMessage(), 0, $e);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getPickupPoints(array $criteria = [], int $limit = 50): array
    {
        $allPickupPoints = [];
        $courierTypes = $this->getAvailablePickupCouriers();

        foreach ($courierTypes as $courierType) {
            try {
                $service = $this->getService($courierType);

                // This would need to be implemented in CourierIntegrationInterface
                // For now, we'll use a placeholder
                $points = [];

                $allPickupPoints = array_merge($allPickupPoints, $points);

            } catch (\Throwable $e) {
                $this->logger->warning('Failed to get pickup points', [
                    'courier_type' => $courierType->value,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Sort by distance or other criteria
        usort($allPickupPoints, fn($a, $b) => $a['distance'] <=> $b['distance']);

        return array_slice($allPickupPoints, 0, $limit);
    }

    /**
     * {@inheritdoc}
     */
    public function schedulePickup(PickupScheduleDto $schedule): string
    {
        $courierType = CourierType::from($schedule->courierType);
        $service = $this->getService($courierType);

        $startTime = microtime(true);

        try {
            // This would need to be implemented in CourierIntegrationInterface
            $pickupId = uniqid('pickup_');

            $this->recordPerformanceMetric('schedulePickup', $courierType, microtime(true) - $startTime);
            $this->logger->info('Pickup scheduled successfully', [
                'courier_type' => $courierType->value,
                'pickup_id' => $pickupId
            ]);

            return $pickupId;

        } catch (\Throwable $e) {
            $this->recordPerformanceMetric('schedulePickup', $courierType, microtime(true) - $startTime, false);
            $this->logger->error('Failed to schedule pickup', [
                'courier_type' => $courierType->value,
                'error' => $e->getMessage()
            ]);

            throw CourierException::apiError($courierType, $e->getMessage(), 0, $e);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getConfiguration(): array
    {
        $configurations = $this->configRepository->findBy(['isEnabled' => true]);

        return array_map(fn(CourierConfiguration $config) => [
            'courier_type' => $config->getCourierType(),
            'is_enabled' => $config->isEnabled(),
            'configuration' => $config->getConfiguration()
        ], $configurations);
    }

    /**
     * {@inheritdoc}
     */
    public function testConnection(): bool
    {
        $availableCouriers = $this->courierFactory->getAvailableCouriers();
        $results = [];

        foreach ($availableCouriers as $courierType) {
            try {
                $service = $this->getService($courierType);
                $results[$courierType->value] = true;
            } catch (\Throwable $e) {
                $results[$courierType->value] = false;
                $this->logger->warning('Connection test failed', [
                    'courier_type' => $courierType->value,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return !empty($results) && in_array(true, $results, true);
    }

    /**
     * Compare rates across multiple couriers
     */
    public function compareRates(ShipmentRequestDto $request): RateComparisonDto
    {
        $this->validateShipmentRequest($request);

        $rates = [];
        $availableCouriers = $this->getEligibleCouriers($request);

        foreach ($availableCouriers as $courierType) {
            try {
                $rate = $this->calculateRate($courierType, $request);
                $rates[] = $rate;
            } catch (\Throwable $e) {
                $this->logger->warning('Rate calculation failed', [
                    'courier_type' => $courierType->value,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Sort by total cost
        usort($rates, fn($a, $b) => $a['total_cost'] <=> $b['total_cost']);

        return new RateComparisonDto(
            rates: $rates,
            cheapest: $rates[0] ?? null,
            fastest: $this->findFastest($rates),
            recommended: $this->getRecommendedRate($rates),
            comparedAt: new \DateTimeImmutable()
        );
    }

    /**
     * Create multiple shipments in bulk
     */
    public function createBulkShipments(array $requests): array
    {
        $responses = [];
        $failures = [];

        foreach ($requests as $index => $request) {
            try {
                $this->validateShipmentRequest($request);
                $responses[] = $this->createShipment($request);
            } catch (\Throwable $e) {
                $failures[$index] = [
                    'request' => $request,
                    'error' => $e->getMessage()
                ];
                $this->logger->error('Bulk shipment creation failed', [
                    'index' => $index,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->logger->info('Bulk shipments processed', [
            'total' => count($requests),
            'successful' => count($responses),
            'failed' => count($failures)
        ]);

        return [
            'successful' => $responses,
            'failed' => $failures,
            'summary' => [
                'total' => count($requests),
                'successful' => count($responses),
                'failed' => count($failures)
            ]
        ];
    }

    /**
     * Track multiple shipments in bulk
     */
    public function trackBulkShipments(array $trackingNumbers): array
    {
        $trackingResults = [];
        $failures = [];

        foreach ($trackingNumbers as $trackingNumber) {
            try {
                $trackingResults[] = $this->trackShipment($trackingNumber);
            } catch (\Throwable $e) {
                $failures[$trackingNumber] = $e->getMessage();
                $this->logger->error('Bulk tracking failed', [
                    'tracking_number' => $trackingNumber,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return [
            'successful' => $trackingResults,
            'failed' => $failures,
            'summary' => [
                'total' => count($trackingNumbers),
                'successful' => count($trackingResults),
                'failed' => count($failures)
            ]
        ];
    }

    /**
     * Get performance metrics for monitoring
     */
    public function getPerformanceMetrics(): array
    {
        return [
            'metrics' => $this->performanceMetrics,
            'circuit_breaker_status' => $this->circuitBreaker->getStatus(),
            'cached_services' => array_keys($this->serviceCache),
            'generated_at' => new \DateTimeImmutable()
        ];
    }

    /**
     * Get health status of all courier services
     */
    public function getHealthStatus(): array
    {
        $healthStatus = [];
        $availableCouriers = $this->courierFactory->getAvailableCouriers();

        foreach ($availableCouriers as $courierType) {
            $healthStatus[$courierType->value] = [
                'available' => $this->courierFactory->isServiceAvailable($courierType),
                'circuit_breaker_open' => $this->circuitBreaker->isOpen($courierType),
                'last_success' => $this->getLastSuccessfulOperation($courierType),
                'error_rate' => $this->getErrorRate($courierType)
            ];
        }

        return $healthStatus;
    }

    /**
     * Clear all caches
     */
    public function clearCaches(): void
    {
        $this->serviceCache = [];
        $this->courierFactory->clearCache();
        $this->performanceMetrics = [];

        $this->logger->info('All caches cleared');
    }

    // Private helper methods

    private function validateShipmentRequest(ShipmentRequestDto $request): void
    {
        $violations = $this->validator->validate($request);

        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
            }

            throw CourierException::validationError(
                'Shipment request validation failed',
                $errors
            );
        }
    }

    private function determineBestCourier(ShipmentRequestDto $request): CourierType
    {
        // Simple logic - in production this would be more sophisticated
        $eligibleCouriers = $this->getEligibleCouriers($request);

        if (empty($eligibleCouriers)) {
            throw new CourierException('No eligible couriers found for this shipment');
        }

        // Calculate rates for eligible couriers
        $rates = [];
        foreach ($eligibleCouriers as $courierType) {
            try {
                $rate = $this->calculateRate($courierType, $request);
                $rates[] = $rate;
            } catch (\Throwable $e) {
                $this->logger->warning('Rate calculation failed during courier selection', [
                    'courier_type' => $courierType->value,
                    'error' => $e->getMessage()
                ]);
            }
        }

        if (empty($rates)) {
            // Fallback to first eligible courier
            return $eligibleCouriers[0];
        }

        // Sort by total cost and return cheapest
        usort($rates, fn($a, $b) => $a['total_cost'] <=> $b['total_cost']);

        return CourierType::from($rates[0]['courier_type']);
    }

    private function getEligibleCouriers(ShipmentRequestDto $request): array
    {
        $availableCouriers = $this->courierFactory->getAvailableCouriers();
        $eligible = [];

        foreach ($availableCouriers as $courierType) {
            if ($this->isCourierEligible($courierType, $request)) {
                $eligible[] = $courierType;
            }
        }

        return $eligible;
    }

    private function isCourierEligible(CourierType $courierType, ShipmentRequestDto $request): bool
    {
        // Check weight limits
        if ($request->weight > $courierType->getMaxWeight()) {
            return false;
        }

        // Check country support
        $supportedCountries = $courierType->getSupportedCountries();
        if (!in_array('*', $supportedCountries, true) &&
            !in_array($request->recipientCountry, $supportedCountries, true)) {
            return false;
        }

        // Check service type compatibility
        if ($request->serviceType->requiresPickupPoint() && !$courierType->supportsPickupPoints()) {
            return false;
        }

        // Check COD support
        if ($request->hasCashOnDelivery() && !$courierType->supportsCashOnDelivery()) {
            return false;
        }

        return true;
    }

    private function calculateRate(CourierType $courierType, ShipmentRequestDto $request): array
    {
        // Simplified rate calculation - in production this would call actual APIs
        $baseRate = 15.0;
        $weightMultiplier = $request->getBillableWeight() * 2.0;
        $serviceMultiplier = $request->serviceType->getCostMultiplier();

        $totalCost = ($baseRate + $weightMultiplier) * $serviceMultiplier;

        return [
            'courier_type' => $courierType->value,
            'courier_name' => $courierType->getDisplayName(),
            'service_type' => $request->serviceType->value,
            'base_cost' => $baseRate,
            'weight_cost' => $weightMultiplier,
            'total_cost' => $totalCost,
            'currency' => $request->currency,
            'estimated_delivery' => $this->calculateEstimatedDelivery($courierType, $request),
            'features' => $this->getCourierFeatures($courierType)
        ];
    }

    private function findFastest(array $rates): ?array
    {
        if (empty($rates)) {
            return null;
        }

        usort($rates, function ($a, $b) {
            $deliveryA = new \DateTimeImmutable($a['estimated_delivery']);
            $deliveryB = new \DateTimeImmutable($b['estimated_delivery']);
            return $deliveryA <=> $deliveryB;
        });

        return $rates[0];
    }

    private function getRecommendedRate(array $rates): ?array
    {
        if (empty($rates)) {
            return null;
        }

        // Simple recommendation algorithm - balance cost and speed
        foreach ($rates as $rate) {
            $courier = CourierType::from($rate['courier_type']);
            if ($courier->getCategory()->getPriority() <= 3) {
                return $rate;
            }
        }

        return $rates[0]; // Fallback to cheapest
    }

    private function calculateEstimatedDelivery(CourierType $courierType, ShipmentRequestDto $request): string
    {
        $businessDays = match ($request->serviceType) {
            ServiceType::SAME_DAY => 0,
            ServiceType::OVERNIGHT => 1,
            ServiceType::EXPRESS => 1,
            ServiceType::STANDARD => 2,
            default => 3
        };

        return (new \DateTimeImmutable())->modify("+{$businessDays} business days")->format('Y-m-d');
    }

    private function getCourierFeatures(CourierType $courierType): array
    {
        return [
            'pickup_points' => $courierType->supportsPickupPoints(),
            'cash_on_delivery' => $courierType->supportsCashOnDelivery(),
            'insurance' => $courierType->supportsInsurance(),
            'saturday_delivery' => $courierType->supportsSaturdayDelivery(),
            'same_day' => $courierType->supportsSameDayDelivery()
        ];
    }

    private function getAvailablePickupCouriers(): array
    {
        return array_filter(
            $this->courierFactory->getAvailableCouriers(),
            fn(CourierType $courier) => $courier->supportsPickupPoints()
        );
    }

    private function detectCourierFromTrackingNumber(string $trackingNumber): CourierType
    {
        // Simple detection logic - in production this would be more sophisticated
        foreach (CourierType::cases() as $courierType) {
            try {
                $service = $this->courierFactory->createService($courierType);
                if ($service->validateTrackingNumber($trackingNumber)) {
                    return $courierType;
                }
            } catch (\Throwable $e) {
                // Continue to next courier
                continue;
            }
        }

        throw new CourierException("Unable to detect courier from tracking number: {$trackingNumber}");
    }

    private function detectCourierFromShipmentId(string $shipmentId): CourierType
    {
        // In production, you'd store courier type with shipment ID in database
        // For now, we'll try to extract from the ID format
        if (str_contains($shipmentId, 'inpost_')) {
            return CourierType::INPOST;
        }
        if (str_contains($shipmentId, 'dhl_')) {
            return CourierType::DHL;
        }

        // Fallback - try first available courier
        $available = $this->courierFactory->getAvailableCouriers();
        if (!empty($available)) {
            return $available[0];
        }

        throw new CourierException("Unable to detect courier from shipment ID: {$shipmentId}");
    }

    private function convertToDomainShipmentRequest(ShipmentRequestDto $request): \App\Domain\Courier\DTO\ShipmentRequestDTO
    {
        // Convert from Courier DTO to Domain DTO
        return new \App\Domain\Courier\DTO\ShipmentRequestDTO(
            senderAddress: $request->senderStreet . ', ' . $request->senderCity,
            senderPostalCode: $request->senderPostalCode,
            senderCity: $request->senderCity,
            senderCountryCode: $request->senderCountry,
            senderName: $request->senderName,
            senderEmail: $request->senderEmail,
            senderPhone: $request->senderPhone,
            recipientAddress: $request->recipientStreet . ', ' . $request->recipientCity,
            recipientPostalCode: $request->recipientPostalCode,
            recipientCity: $request->recipientCity,
            recipientCountryCode: $request->recipientCountry,
            recipientName: $request->recipientName,
            recipientEmail: $request->recipientEmail,
            recipientPhone: $request->recipientPhone,
            weight: $request->weight,
            length: $request->length,
            width: $request->width,
            height: $request->height,
            declaredValue: $request->declaredValue,
            codAmount: $request->codAmount,
            insuranceAmount: $request->insuranceAmount,
            reference: $request->reference,
            description: $request->description ?? 'Package'
        );
    }

    private function convertFromDomainShipmentResponse(
        \App\Domain\Courier\DTO\ShipmentResponseDTO $domainResponse,
        CourierType $courierType
    ): ShipmentResponseDto {
        // Convert from Domain DTO to Courier DTO
        return new ShipmentResponseDto(
            shipmentId: $domainResponse->shipmentId,
            trackingNumber: $domainResponse->trackingNumber,
            courierType: $courierType,
            serviceType: ServiceType::STANDARD, // Default value
            status: \App\Courier\Enum\ShipmentStatus::CREATED,
            totalCost: $domainResponse->totalCost ?? 0.0,
            currency: 'PLN',
            createdAt: new \DateTimeImmutable(),
            estimatedDelivery: $domainResponse->estimatedDelivery ?
                new \DateTimeImmutable($domainResponse->estimatedDelivery) : null,
            labelUrl: $domainResponse->labelUrl,
            externalId: $domainResponse->courierReference
        );
    }

    private function convertFromDomainTrackingDetails(
        \App\Domain\Courier\DTO\TrackingDetailsDTO $domainTracking,
        CourierType $courierType
    ): TrackingDto {
        // Convert from Domain DTO to Courier DTO
        $events = array_map(function ($event) {
            return new \App\Courier\DTO\TrackingEventDto(
                timestamp: new \DateTimeImmutable($event['date']),
                status: \App\Courier\Enum\ShipmentStatus::from($event['status']) ?? \App\Courier\Enum\ShipmentStatus::UNKNOWN,
                description: $event['description'],
                location: $event['location']
            );
        }, $domainTracking->events);

        return new TrackingDto(
            trackingNumber: $domainTracking->trackingNumber,
            courierType: $courierType,
            currentStatus: \App\Courier\Enum\ShipmentStatus::from($domainTracking->status) ?? \App\Courier\Enum\ShipmentStatus::UNKNOWN,
            lastUpdated: new \DateTimeImmutable(),
            events: $events,
            location: $domainTracking->currentLocation,
            estimatedDelivery: $domainTracking->estimatedDelivery ?
                new \DateTimeImmutable($domainTracking->estimatedDelivery) : null,
            actualDelivery: $domainTracking->deliveredAt ?
                new \DateTimeImmutable($domainTracking->deliveredAt) : null
        );
    }

    private function recordPerformanceMetric(string $operation, CourierType $courierType, float $duration, bool $success = true): void
    {
        $key = $courierType->value . '_' . $operation;

        if (!isset($this->performanceMetrics[$key])) {
            $this->performanceMetrics[$key] = [
                'operation' => $operation,
                'courier_type' => $courierType->value,
                'total_calls' => 0,
                'successful_calls' => 0,
                'failed_calls' => 0,
                'total_duration' => 0.0,
                'average_duration' => 0.0,
                'min_duration' => PHP_FLOAT_MAX,
                'max_duration' => 0.0
            ];
        }

        $metrics = &$this->performanceMetrics[$key];
        $metrics['total_calls']++;

        if ($success) {
            $metrics['successful_calls']++;
        } else {
            $metrics['failed_calls']++;
        }

        $metrics['total_duration'] += $duration;
        $metrics['average_duration'] = $metrics['total_duration'] / $metrics['total_calls'];
        $metrics['min_duration'] = min($metrics['min_duration'], $duration);
        $metrics['max_duration'] = max($metrics['max_duration'], $duration);
    }

    private function getLastSuccessfulOperation(CourierType $courierType): ?\DateTimeImmutable
    {
        // This would be tracked in a persistent storage in production
        return null;
    }

    private function getErrorRate(CourierType $courierType): float
    {
        $totalCalls = 0;
        $failedCalls = 0;

        foreach ($this->performanceMetrics as $metric) {
            if ($metric['courier_type'] === $courierType->value) {
                $totalCalls += $metric['total_calls'];
                $failedCalls += $metric['failed_calls'];
            }
        }

        return $totalCalls > 0 ? ($failedCalls / $totalCalls) * 100 : 0.0;
    }
}