<?php

declare(strict_types=1);

namespace App\Courier\Service;

use App\Courier\Contracts\CourierApiInterface;
use App\Courier\DTO\{ShipmentRequestDto, ShipmentResponseDto, TrackingDto, LabelDto, PickupPointDto};
use App\Courier\Enum\{CourierType, ServiceType};
use App\Courier\Exception\{CourierException, ShipmentException};
use App\Courier\Factory\CourierServiceFactory;
use Psr\Log\LoggerInterface;

/**
 * High-level manager for coordinating courier services
 *
 * Provides unified interface for working with multiple courier services
 * and implements business logic for courier selection and fallback
 */
class CourierServiceManager
{
    private array $preferredCouriers = [];

    public function __construct(
        private readonly CourierServiceFactory $courierFactory,
        private readonly LoggerInterface $logger,
        private readonly array $configuration = []
    ) {
        $this->preferredCouriers = $this->configuration['preferred_couriers'] ?? [];
    }

    /**
     * Create shipment with automatic courier selection
     */
    public function createShipment(
        ShipmentRequestDto $request,
        ?CourierType $preferredCourier = null,
        bool $enableFallback = true
    ): ShipmentResponseDto {
        $couriers = $this->getCourierPreferenceOrder($request, $preferredCourier);

        $lastException = null;

        foreach ($couriers as $courierType) {
            try {
                $service = $this->courierFactory->createCourierService($courierType);

                if (!$service->testConnection()) {
                    $this->logger->warning(
                        sprintf('Courier %s is not available', $courierType->getDisplayName()),
                        ['courier_type' => $courierType->value]
                    );
                    continue;
                }

                $response = $service->createShipment($request);

                $this->logger->info(
                    sprintf('Shipment created successfully with %s', $courierType->getDisplayName()),
                    [
                        'courier_type' => $courierType->value,
                        'shipment_id' => $response->shipmentId,
                        'tracking_number' => $response->trackingNumber
                    ]
                );

                return $response;

            } catch (CourierException $e) {
                $lastException = $e;

                $this->logger->warning(
                    sprintf('Failed to create shipment with %s: %s', $courierType->getDisplayName(), $e->getMessage()),
                    [
                        'courier_type' => $courierType->value,
                        'error' => $e->getMessage(),
                        'fallback_enabled' => $enableFallback
                    ]
                );

                if (!$enableFallback) {
                    throw $e;
                }
            }
        }

        // If we get here, all couriers failed
        throw ShipmentException::creationFailed(
            $lastException?->getMessage() ?? 'All courier services failed',
            $preferredCourier ?? CourierType::INPOST,
            $request->toArray()
        );
    }

    /**
     * Track shipment across all couriers
     */
    public function trackShipment(string $trackingNumber, ?CourierType $courierType = null): TrackingDto
    {
        $couriersToTry = $courierType !== null
            ? [$courierType]
            : $this->courierFactory->getAvailableCourierTypes();

        $lastException = null;

        foreach ($couriersToTry as $courier) {
            try {
                $service = $this->courierFactory->createCourierService($courier);
                return $service->trackShipment($trackingNumber);

            } catch (CourierException $e) {
                $lastException = $e;

                $this->logger->debug(
                    sprintf('Tracking failed with %s: %s', $courier->getDisplayName(), $e->getMessage()),
                    [
                        'courier_type' => $courier->value,
                        'tracking_number' => $trackingNumber
                    ]
                );
            }
        }

        throw ShipmentException::trackingUnavailable($trackingNumber, $courierType);
    }

    /**
     * Find best pickup points from all available couriers
     */
    public function findPickupPoints(
        array $criteria,
        ?CourierType $preferredCourier = null,
        int $limit = 50
    ): array {
        $allPickupPoints = [];
        $couriersToQuery = $preferredCourier !== null
            ? [$preferredCourier]
            : $this->getPickupPointSupportingCouriers();

        foreach ($couriersToQuery as $courierType) {
            try {
                $service = $this->courierFactory->createCourierService($courierType);
                $points = $service->getPickupPoints($criteria, $limit);

                $allPickupPoints = array_merge($allPickupPoints, $points);

            } catch (CourierException $e) {
                $this->logger->warning(
                    sprintf('Failed to get pickup points from %s: %s', $courierType->getDisplayName(), $e->getMessage()),
                    ['courier_type' => $courierType->value]
                );
            }
        }

        // Sort by distance if location criteria provided
        if (isset($criteria['latitude'], $criteria['longitude'])) {
            usort($allPickupPoints, function (PickupPointDto $a, PickupPointDto $b) use ($criteria) {
                $distanceA = $a->getDistanceFrom($criteria['latitude'], $criteria['longitude']);
                $distanceB = $b->getDistanceFrom($criteria['latitude'], $criteria['longitude']);
                return $distanceA <=> $distanceB;
            });
        }

        return array_slice($allPickupPoints, 0, $limit);
    }

    /**
     * Generate label with fallback
     */
    public function generateLabel(
        string $shipmentId,
        CourierType $courierType,
        string $format = 'pdf'
    ): LabelDto {
        $service = $this->courierFactory->createCourierService($courierType);
        return $service->generateLabel($shipmentId, $format);
    }

    /**
     * Get available couriers for specific service type
     */
    public function getAvailableCouriersForService(ServiceType $serviceType): array
    {
        $availableCouriers = [];

        foreach ($this->courierFactory->getAvailableCourierTypes() as $courierType) {
            try {
                $service = $this->courierFactory->createCourierService($courierType);
                $supportedTypes = $service->getSupportedServiceTypes();

                if (in_array($serviceType, $supportedTypes, true)) {
                    $availableCouriers[] = $courierType;
                }

            } catch (CourierException $e) {
                $this->logger->debug(
                    sprintf('Could not check service types for %s: %s', $courierType->getDisplayName(), $e->getMessage())
                );
            }
        }

        return $availableCouriers;
    }

    /**
     * Get courier preference order for request
     */
    private function getCourierPreferenceOrder(
        ShipmentRequestDto $request,
        ?CourierType $preferredCourier = null
    ): array {
        if ($preferredCourier !== null) {
            return [$preferredCourier];
        }

        $availableCouriers = $this->getAvailableCouriersForService($request->serviceType);

        // Apply preference order
        $orderedCouriers = [];

        // First, add preferred couriers in order
        foreach ($this->preferredCouriers as $preferred) {
            $preferredType = CourierType::from($preferred);
            if (in_array($preferredType, $availableCouriers, true)) {
                $orderedCouriers[] = $preferredType;
            }
        }

        // Then add remaining couriers
        foreach ($availableCouriers as $courier) {
            if (!in_array($courier, $orderedCouriers, true)) {
                $orderedCouriers[] = $courier;
            }
        }

        return $orderedCouriers;
    }

    /**
     * Get couriers supporting pickup points
     */
    private function getPickupPointSupportingCouriers(): array
    {
        return array_filter(
            $this->courierFactory->getAvailableCourierTypes(),
            fn(CourierType $type) => $type->supportsPickupPoints()
        );
    }

    /**
     * Get service statistics
     */
    public function getServiceStatistics(): array
    {
        $statistics = [
            'available_couriers' => 0,
            'total_couriers' => count(CourierType::cases()),
            'courier_details' => [],
        ];

        foreach (CourierType::cases() as $courierType) {
            $isAvailable = $this->courierFactory->isCourierServiceAvailable($courierType);
            $statistics['courier_details'][$courierType->value] = [
                'display_name' => $courierType->getDisplayName(),
                'is_available' => $isAvailable,
                'supports_pickup_points' => $courierType->supportsPickupPoints(),
                'supports_cod' => $courierType->supportsCashOnDelivery(),
                'supports_insurance' => $courierType->supportsInsurance(),
                'max_weight' => $courierType->getMaxWeight(),
            ];

            if ($isAvailable) {
                $statistics['available_couriers']++;
            }
        }

        return $statistics;
    }
}