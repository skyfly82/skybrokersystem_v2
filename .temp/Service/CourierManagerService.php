<?php

declare(strict_types=1);

namespace App\Courier\Service;

use App\Courier\Contracts\{CourierApiInterface, CourierRateInterface};
use App\Courier\DTO\{RateRequestDto, RateResponseDto, ShipmentRequestDto, ShipmentResponseDto};
use App\Courier\Enum\{CourierType, ServiceType};
use App\Courier\Exception\CourierException;
use App\Courier\Factory\CourierServiceFactory;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use App\Courier\Event\{CourierRateComparedEvent, CourierSelectedEvent};

/**
 * Central courier management service
 *
 * Provides high-level courier operations including rate comparison,
 * automatic courier selection, and bulk operations across multiple couriers.
 */
class CourierManagerService
{
    private array $cachedServices = [];

    public function __construct(
        private readonly CourierServiceFactory $courierFactory,
        private readonly LoggerInterface $logger,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly array $courierPriorities = [],
        private readonly array $courierSettings = []
    ) {
    }

    /**
     * Compare rates across multiple couriers
     *
     * @param RateRequestDto $request Rate request
     * @param array<CourierType>|null $couriers Specific couriers to compare (null = all available)
     * @return array<RateResponseDto> Sorted rates (cheapest first)
     */
    public function compareRates(RateRequestDto $request, ?array $couriers = null): array
    {
        $this->logger->info('Starting rate comparison', [
            'origin' => $request->senderAddress->country,
            'destination' => $request->recipientAddress->country,
            'weight' => $request->parcel->weight,
        ]);

        $couriers = $couriers ?? $this->getAvailableCouriers($request);
        $rates = [];
        $errors = [];

        foreach ($couriers as $courierType) {
            try {
                $service = $this->getCourierService($courierType);

                if (!$service instanceof CourierRateInterface) {
                    continue;
                }

                if (!$service->validateRateRequest($request)) {
                    $this->logger->debug('Rate request not valid for courier', [
                        'courier' => $courierType->value
                    ]);
                    continue;
                }

                $courierRates = $service->getRates($request);
                $rates = array_merge($rates, $courierRates);

                $this->logger->debug('Got rates from courier', [
                    'courier' => $courierType->value,
                    'rate_count' => count($courierRates)
                ]);

            } catch (CourierException $e) {
                $errors[$courierType->value] = $e->getMessage();
                $this->logger->warning('Failed to get rates from courier', [
                    'courier' => $courierType->value,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Sort rates by total cost
        usort($rates, fn($a, $b) => $a->totalCost <=> $b->totalCost);

        $this->eventDispatcher->dispatch(new CourierRateComparedEvent($request, $rates, $errors));

        $this->logger->info('Rate comparison completed', [
            'total_rates' => count($rates),
            'errors' => count($errors),
            'cheapest' => $rates[0]->courierType->value ?? null,
        ]);

        return $rates;
    }

    /**
     * Get best rate based on criteria
     *
     * @param RateRequestDto $request Rate request
     * @param string $criteria Selection criteria: 'cheapest', 'fastest', 'best_value'
     * @param array<CourierType>|null $couriers Specific couriers to consider
     * @return RateResponseDto Best rate
     */
    public function getBestRate(
        RateRequestDto $request,
        string $criteria = 'cheapest',
        ?array $couriers = null
    ): RateResponseDto {
        $rates = $this->compareRates($request, $couriers);

        if (empty($rates)) {
            throw CourierException::noRatesFound(
                CourierType::INPOST, // Default courier for error context
                ['criteria' => $criteria]
            );
        }

        $bestRate = match ($criteria) {
            'cheapest' => $this->getCheapestRate($rates),
            'fastest' => $this->getFastestRate($rates),
            'best_value' => $this->getBestValueRate($rates),
            default => $rates[0]
        };

        $this->logger->info('Selected best rate', [
            'criteria' => $criteria,
            'selected_courier' => $bestRate->courierType->value,
            'cost' => $bestRate->totalCost,
            'transit_days' => $bestRate->transitDays,
        ]);

        return $bestRate;
    }

    /**
     * Automatically select and create shipment with best courier
     *
     * @param ShipmentRequestDto $shipmentRequest Shipment details
     * @param string $selectionCriteria Selection criteria
     * @return ShipmentResponseDto Created shipment
     */
    public function createShipmentWithBestCourier(
        ShipmentRequestDto $shipmentRequest,
        string $selectionCriteria = 'cheapest'
    ): ShipmentResponseDto {
        // Convert shipment request to rate request
        $rateRequest = $this->convertToRateRequest($shipmentRequest);

        // Get best rate
        $bestRate = $this->getBestRate($rateRequest, $selectionCriteria);

        // Create shipment with selected courier
        $courierService = $this->getCourierService($bestRate->courierType);

        $this->eventDispatcher->dispatch(new CourierSelectedEvent(
            $bestRate->courierType,
            $selectionCriteria,
            $bestRate
        ));

        return $courierService->createShipment($shipmentRequest);
    }

    /**
     * Create shipments in bulk across multiple couriers
     *
     * @param array<ShipmentRequestDto> $shipmentRequests Multiple shipment requests
     * @param bool $optimizeDistribution Distribute across couriers for better rates
     * @return array<ShipmentResponseDto> Created shipments
     */
    public function createBulkShipments(
        array $shipmentRequests,
        bool $optimizeDistribution = true
    ): array {
        $this->logger->info('Starting bulk shipment creation', [
            'shipment_count' => count($shipmentRequests),
            'optimize' => $optimizeDistribution
        ]);

        $results = [];
        $courierDistribution = [];

        foreach ($shipmentRequests as $index => $request) {
            try {
                if ($optimizeDistribution) {
                    $rateRequest = $this->convertToRateRequest($request);
                    $bestRate = $this->getBestRate($rateRequest);
                    $courierType = $bestRate->courierType;
                } else {
                    $courierType = $this->getDefaultCourier($request);
                }

                $service = $this->getCourierService($courierType);
                $response = $service->createShipment($request);

                $results[] = $response;
                $courierDistribution[$courierType->value] = ($courierDistribution[$courierType->value] ?? 0) + 1;

            } catch (CourierException $e) {
                $this->logger->error('Failed to create bulk shipment', [
                    'index' => $index,
                    'error' => $e->getMessage()
                ]);
                // Continue with other shipments
            }
        }

        $this->logger->info('Bulk shipment creation completed', [
            'successful' => count($results),
            'failed' => count($shipmentRequests) - count($results),
            'distribution' => $courierDistribution
        ]);

        return $results;
    }

    /**
     * Get health status of all courier services
     *
     * @return array{available: int, total: int, services: array} Health status
     */
    public function getHealthStatus(): array
    {
        $allCouriers = CourierType::cases();
        $healthStatus = [
            'available' => 0,
            'total' => count($allCouriers),
            'services' => [],
            'last_checked' => new \DateTimeImmutable(),
        ];

        foreach ($allCouriers as $courierType) {
            try {
                $service = $this->getCourierService($courierType);
                $isHealthy = $service->testConnection();

                $healthStatus['services'][$courierType->value] = [
                    'status' => $isHealthy ? 'healthy' : 'unhealthy',
                    'display_name' => $courierType->getDisplayName(),
                    'authenticated' => $service->isAuthenticated(),
                    'last_error' => null,
                ];

                if ($isHealthy) {
                    $healthStatus['available']++;
                }

            } catch (CourierException $e) {
                $healthStatus['services'][$courierType->value] = [
                    'status' => 'error',
                    'display_name' => $courierType->getDisplayName(),
                    'authenticated' => false,
                    'last_error' => $e->getMessage(),
                ];
            }
        }

        return $healthStatus;
    }

    /**
     * Get courier service statistics
     *
     * @return array Performance and usage statistics
     */
    public function getStatistics(): array
    {
        return [
            'factory_cached_instances' => $this->courierFactory->getInstanceCount(),
            'manager_cached_services' => count($this->cachedServices),
            'available_couriers' => count($this->getAvailableCourierTypes()),
            'total_couriers' => count(CourierType::cases()),
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
        ];
    }

    /**
     * Clear all caches
     */
    public function clearCaches(): void
    {
        $this->cachedServices = [];
        $this->courierFactory->clearCache();
        $this->logger->info('Cleared courier manager caches');
    }

    // =====================================
    // Private Helper Methods
    // =====================================

    /**
     * Get courier service instance with caching
     */
    private function getCourierService(CourierType $courierType): CourierApiInterface
    {
        if (!isset($this->cachedServices[$courierType->value])) {
            $this->cachedServices[$courierType->value] = $this->courierFactory->createCourierService($courierType);
        }

        return $this->cachedServices[$courierType->value];
    }

    /**
     * Get available couriers for request
     */
    private function getAvailableCouriers(RateRequestDto $request): array
    {
        $allCouriers = CourierType::cases();
        $availableCouriers = [];

        foreach ($allCouriers as $courierType) {
            // Check if courier supports destination country
            $supportedCountries = $courierType->getSupportedCountries();
            if (!in_array('*', $supportedCountries) &&
                !in_array($request->recipientAddress->country, $supportedCountries)) {
                continue;
            }

            // Check weight limits
            if ($request->parcel->weight > $courierType->getMaxWeight()) {
                continue;
            }

            $availableCouriers[] = $courierType;
        }

        return $availableCouriers;
    }

    /**
     * Get available courier types
     */
    private function getAvailableCourierTypes(): array
    {
        return $this->courierFactory->getAvailableCourierTypes();
    }

    /**
     * Get cheapest rate from array
     */
    private function getCheapestRate(array $rates): RateResponseDto
    {
        return min($rates, fn($a, $b) => $a->totalCost <=> $b->totalCost);
    }

    /**
     * Get fastest rate from array
     */
    private function getFastestRate(array $rates): RateResponseDto
    {
        return min($rates, function ($a, $b) {
            if ($a->estimatedDelivery && $b->estimatedDelivery) {
                return $a->estimatedDelivery <=> $b->estimatedDelivery;
            }
            return $a->transitDays <=> $b->transitDays;
        });
    }

    /**
     * Get best value rate (cost vs speed optimization)
     */
    private function getBestValueRate(array $rates): RateResponseDto
    {
        return max($rates, fn($a, $b) => $a->getValueScore() <=> $b->getValueScore());
    }

    /**
     * Convert shipment request to rate request
     */
    private function convertToRateRequest(ShipmentRequestDto $shipmentRequest): RateRequestDto
    {
        return new RateRequestDto(
            senderAddress: new \App\Courier\DTO\AddressDto(
                name: $shipmentRequest->senderName,
                street: $shipmentRequest->senderStreet,
                city: $shipmentRequest->senderCity,
                postalCode: $shipmentRequest->senderPostalCode,
                country: $shipmentRequest->senderCountry,
                email: $shipmentRequest->senderEmail,
                phone: $shipmentRequest->senderPhone
            ),
            recipientAddress: new \App\Courier\DTO\AddressDto(
                name: $shipmentRequest->recipientName,
                street: $shipmentRequest->recipientStreet,
                city: $shipmentRequest->recipientCity,
                postalCode: $shipmentRequest->recipientPostalCode,
                country: $shipmentRequest->recipientCountry,
                email: $shipmentRequest->recipientEmail,
                phone: $shipmentRequest->recipientPhone
            ),
            parcel: new \App\Courier\DTO\ParcelDto(
                weight: $shipmentRequest->weight,
                length: $shipmentRequest->length,
                width: $shipmentRequest->width,
                height: $shipmentRequest->height,
                description: $shipmentRequest->description,
                reference: $shipmentRequest->reference,
                declaredValue: $shipmentRequest->declaredValue
            ),
            serviceType: $shipmentRequest->serviceType,
            codAmount: $shipmentRequest->codAmount,
            insuranceAmount: $shipmentRequest->insuranceAmount
        );
    }

    /**
     * Get default courier for shipment
     */
    private function getDefaultCourier(ShipmentRequestDto $request): CourierType
    {
        // Check if domestic Polish shipment
        if ($request->senderCountry === 'PL' && $request->recipientCountry === 'PL') {
            return CourierType::INPOST; // Default to InPost for domestic
        }

        // International shipment
        return CourierType::DHL; // Default to DHL for international
    }
}