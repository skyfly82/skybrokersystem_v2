<?php

declare(strict_types=1);

namespace App\Domain\Courier\Contracts;

use App\Domain\Courier\DTO\RatingRequestDTO;
use App\Domain\Courier\DTO\RatingResponseDTO;
use App\Domain\Courier\Exception\RatingCalculationException;

/**
 * Modern rating calculation interface with multiple service options
 * Migrated from CakePHP rating patterns with PHP 8.4 enhancements
 */
interface RatingCalculatorInterface
{
    /**
     * Calculate shipping rates for given request
     *
     * @throws RatingCalculationException
     */
    public function calculateRates(RatingRequestDTO $request): RatingResponseDTO;

    /**
     * Calculate rates for multiple service options
     *
     * @return array<RatingResponseDTO>
     * @throws RatingCalculationException
     */
    public function calculateAllRates(RatingRequestDTO $request): array;

    /**
     * Get available service types for route
     *
     * @return array<string>
     */
    public function getAvailableServices(RatingRequestDTO $request): array;

    /**
     * Check if service is available for given route
     */
    public function isServiceAvailable(RatingRequestDTO $request, string $serviceCode): bool;

    /**
     * Get estimated delivery time for service
     */
    public function getEstimatedDeliveryTime(RatingRequestDTO $request, string $serviceCode): ?\DateTimeInterface;

    /**
     * Get additional fees and surcharges
     */
    public function getAdditionalFees(RatingRequestDTO $request, string $serviceCode): array;

    /**
     * Validate rating request
     *
     * @throws RatingCalculationException
     */
    public function validateRequest(RatingRequestDTO $request): bool;
}