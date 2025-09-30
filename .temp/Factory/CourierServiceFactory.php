<?php

declare(strict_types=1);

namespace App\Courier\Factory;

use App\Courier\Contracts\CourierApiInterface;
use App\Courier\Enum\CourierType;
use App\Courier\Exception\CourierException;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Factory for creating courier service instances
 *
 * Implements the Factory pattern to provide consistent courier service creation
 * and dependency injection
 */
class CourierServiceFactory
{
    private array $serviceInstances = [];

    public function __construct(
        private readonly ContainerInterface $container,
        private readonly LoggerInterface $logger,
        private readonly array $courierConfigurations = []
    ) {
    }

    /**
     * Create or get courier service instance
     */
    public function createCourierService(CourierType $courierType): CourierApiInterface
    {
        $cacheKey = $courierType->value;

        // Return cached instance if exists
        if (isset($this->serviceInstances[$cacheKey])) {
            return $this->serviceInstances[$cacheKey];
        }

        $serviceClass = $courierType->getServiceClass();

        // Check if service class exists
        if (!class_exists($serviceClass)) {
            throw CourierException::serviceUnavailable(
                $courierType,
                sprintf('Service class %s not found', $serviceClass)
            );
        }

        // Get configuration for the courier
        $config = $this->getCourierConfiguration($courierType);

        try {
            // Create service instance
            if ($this->container->has($serviceClass)) {
                $service = $this->container->get($serviceClass);
            } else {
                $service = new $serviceClass(
                    $this->container->get('http_client'),
                    $this->logger,
                    $config
                );
            }

            // Verify service implements correct interface
            if (!$service instanceof CourierApiInterface) {
                throw CourierException::serviceUnavailable(
                    $courierType,
                    sprintf('Service class %s does not implement CourierApiInterface', $serviceClass)
                );
            }

            // Cache the instance
            $this->serviceInstances[$cacheKey] = $service;

            $this->logger->info(
                sprintf('Created courier service instance for %s', $courierType->getDisplayName()),
                ['courier_type' => $courierType->value]
            );

            return $service;

        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf('Failed to create courier service for %s: %s', $courierType->getDisplayName(), $e->getMessage()),
                [
                    'courier_type' => $courierType->value,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]
            );

            throw CourierException::serviceUnavailable(
                $courierType,
                sprintf('Failed to initialize service: %s', $e->getMessage())
            );
        }
    }

    /**
     * Create all available courier services
     *
     * @return array<CourierType, CourierApiInterface>
     */
    public function createAllServices(): array
    {
        $services = [];

        foreach (CourierType::cases() as $courierType) {
            try {
                $services[$courierType->value] = $this->createCourierService($courierType);
            } catch (CourierException $e) {
                $this->logger->warning(
                    sprintf('Skipping unavailable courier service: %s', $courierType->getDisplayName()),
                    [
                        'courier_type' => $courierType->value,
                        'error' => $e->getMessage()
                    ]
                );
            }
        }

        return $services;
    }

    /**
     * Get available courier types
     *
     * @return array<CourierType>
     */
    public function getAvailableCourierTypes(): array
    {
        $availableTypes = [];

        foreach (CourierType::cases() as $courierType) {
            try {
                $this->createCourierService($courierType);
                $availableTypes[] = $courierType;
            } catch (CourierException) {
                // Service not available, skip
            }
        }

        return $availableTypes;
    }

    /**
     * Check if courier service is available
     */
    public function isCourierServiceAvailable(CourierType $courierType): bool
    {
        try {
            $service = $this->createCourierService($courierType);
            return $service->testConnection();
        } catch (CourierException) {
            return false;
        }
    }

    /**
     * Get courier configuration
     */
    private function getCourierConfiguration(CourierType $courierType): array
    {
        return $this->courierConfigurations[$courierType->value] ?? [];
    }

    /**
     * Clear cached service instances
     */
    public function clearCache(): void
    {
        $this->serviceInstances = [];
        $this->logger->info('Cleared courier service factory cache');
    }

    /**
     * Get service instance count (for monitoring)
     */
    public function getInstanceCount(): int
    {
        return count($this->serviceInstances);
    }

    /**
     * Get cached courier types
     */
    public function getCachedCourierTypes(): array
    {
        return array_keys($this->serviceInstances);
    }
}