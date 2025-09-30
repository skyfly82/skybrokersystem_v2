<?php

declare(strict_types=1);

namespace App\Courier\Service;

use App\Courier\Contracts\CourierApiInterface;
use App\Courier\Enum\CourierType;
use App\Courier\Exception\CourierException;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Courier Service Factory - creates courier service instances based on CourierType
 *
 * Implements Factory Pattern with Service Locator to create courier service instances.
 * Supports lazy loading and caching of courier services for optimal performance.
 */
class CourierServiceFactory
{
    private array $serviceInstances = [];
    private array $serviceClassMap = [];

    public function __construct(
        private readonly ContainerInterface $container,
        private readonly LoggerInterface $logger
    ) {
        $this->initializeServiceClassMap();
    }

    /**
     * Create courier service instance for given courier type
     *
     * @throws CourierException When courier service cannot be created
     */
    public function createService(CourierType $courierType): CourierIntegrationInterface
    {
        // Return cached instance if available
        if (isset($this->serviceInstances[$courierType->value])) {
            return $this->serviceInstances[$courierType->value];
        }

        $serviceClass = $this->getServiceClass($courierType);

        if (!class_exists($serviceClass)) {
            $this->logger->error('Courier service class not found', [
                'courier_type' => $courierType->value,
                'service_class' => $serviceClass
            ]);

            throw CourierException::serviceNotImplemented($courierType);
        }

        try {
            // Try to get service from container first
            if ($this->container->has($serviceClass)) {
                $service = $this->container->get($serviceClass);
            } else {
                // Fallback to direct instantiation
                $service = $this->instantiateService($serviceClass, $courierType);
            }

            if (!$service instanceof CourierIntegrationInterface) {
                throw CourierException::invalidServiceImplementation($courierType, $serviceClass);
            }

            // Cache the instance
            $this->serviceInstances[$courierType->value] = $service;

            $this->logger->info('Courier service created successfully', [
                'courier_type' => $courierType->value,
                'service_class' => $serviceClass
            ]);

            return $service;

        } catch (\Throwable $e) {
            $this->logger->error('Failed to create courier service', [
                'courier_type' => $courierType->value,
                'service_class' => $serviceClass,
                'error' => $e->getMessage()
            ]);

            throw CourierException::serviceCreationFailed($courierType, $e->getMessage());
        }
    }

    /**
     * Check if courier service is available
     */
    public function isServiceAvailable(CourierType $courierType): bool
    {
        $serviceClass = $this->getServiceClass($courierType);

        // Check if class exists and is registered in container
        return class_exists($serviceClass) &&
               ($this->container->has($serviceClass) || $this->canInstantiate($serviceClass));
    }

    /**
     * Get all available courier types
     */
    public function getAvailableCouriers(): array
    {
        $available = [];

        foreach (CourierType::cases() as $courierType) {
            if ($this->isServiceAvailable($courierType)) {
                $available[] = $courierType;
            }
        }

        return $available;
    }

    /**
     * Get courier services by category
     */
    public function getServicesByCategory(\App\Courier\Enum\CourierCategory $category): array
    {
        $services = [];
        $couriersByCategory = CourierType::getByCategory($category);

        foreach ($couriersByCategory as $courierType) {
            if ($this->isServiceAvailable($courierType)) {
                $services[] = $courierType;
            }
        }

        return $services;
    }

    /**
     * Get couriers supporting specific feature
     */
    public function getCouriersWithFeature(string $feature): array
    {
        $supportingCouriers = CourierType::getWithFeature($feature);

        return array_filter($supportingCouriers, fn($courier) => $this->isServiceAvailable($courier));
    }

    /**
     * Clear service cache
     */
    public function clearCache(): void
    {
        $this->serviceInstances = [];
        $this->logger->info('Courier service cache cleared');
    }

    /**
     * Get cached service instance count
     */
    public function getCachedInstancesCount(): int
    {
        return count($this->serviceInstances);
    }

    /**
     * Initialize service class mapping
     */
    private function initializeServiceClassMap(): void
    {
        // Use the mapping from CourierType enum
        foreach (CourierType::cases() as $courierType) {
            $this->serviceClassMap[$courierType->value] = $courierType->getServiceClass();
        }
    }

    /**
     * Get service class for courier type
     */
    private function getServiceClass(CourierType $courierType): string
    {
        return $this->serviceClassMap[$courierType->value] ?? throw CourierException::unknownCourierType($courierType);
    }

    /**
     * Instantiate service directly (fallback method)
     */
    private function instantiateService(string $serviceClass, CourierType $courierType): object
    {
        // This is a simplified fallback - in real implementation,
        // you would need proper dependency injection
        $reflection = new \ReflectionClass($serviceClass);

        if (!$reflection->isInstantiable()) {
            throw CourierException::serviceNotInstantiable($courierType, $serviceClass);
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null || $constructor->getNumberOfRequiredParameters() === 0) {
            return new $serviceClass();
        }

        // For services with dependencies, we need the container
        throw CourierException::serviceDependenciesNotResolved($courierType, $serviceClass);
    }

    /**
     * Check if service class can be instantiated
     */
    private function canInstantiate(string $serviceClass): bool
    {
        if (!class_exists($serviceClass)) {
            return false;
        }

        $reflection = new \ReflectionClass($serviceClass);

        if (!$reflection->isInstantiable()) {
            return false;
        }

        $constructor = $reflection->getConstructor();

        // Can instantiate if no constructor or no required parameters
        return $constructor === null || $constructor->getNumberOfRequiredParameters() === 0;
    }
}