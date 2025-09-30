<?php

declare(strict_types=1);

namespace App\Courier\Contracts;

use App\Courier\DTO\RateRequestDto;
use App\Courier\DTO\RateResponseDto;
use App\Courier\Exception\CourierException;

/**
 * Interface for courier rate calculation
 */
interface CourierRateInterface
{
    /**
     * Get shipping rates for a request
     *
     * @param RateRequestDto $request Rate calculation request
     * @return array<RateResponseDto> Available rates for different service types
     * @throws CourierException When rate calculation fails
     */
    public function getRates(RateRequestDto $request): array;

    /**
     * Get single rate for specific service
     *
     * @param RateRequestDto $request Rate calculation request
     * @return RateResponseDto Single rate response
     * @throws CourierException When rate calculation fails
     */
    public function getRate(RateRequestDto $request): RateResponseDto;

    /**
     * Validate if rate request can be processed
     *
     * @param RateRequestDto $request Rate request to validate
     * @return bool True if request is valid
     * @throws CourierException When validation fails
     */
    public function validateRateRequest(RateRequestDto $request): bool;

    /**
     * Get available service types for given route
     *
     * @param string $originCountry Origin country code
     * @param string $destinationCountry Destination country code
     * @return array<string> Available service type codes
     */
    public function getAvailableServices(string $originCountry, string $destinationCountry): array;
}