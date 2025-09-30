<?php

declare(strict_types=1);

namespace App\Courier\Contracts;

use App\Courier\Enum\CourierType;

/**
 * Interface for courier service configuration
 */
interface CourierConfiguratorInterface
{
    /**
     * Configure courier service with credentials and settings
     */
    public function configure(array $configuration): void;

    /**
     * Validate configuration
     */
    public function validateConfiguration(array $configuration): array;

    /**
     * Get required configuration fields
     */
    public function getRequiredConfigurationFields(): array;

    /**
     * Get configuration schema for validation
     */
    public function getConfigurationSchema(): array;

    /**
     * Test configuration by making test API call
     */
    public function testConfiguration(array $configuration): bool;
}