<?php

declare(strict_types=1);

namespace App\Courier\Contracts;

use App\Courier\DTO\PickupPointDto;
use App\Courier\DTO\PickupScheduleDto;
use App\Courier\Exception\CourierException;

/**
 * Interface for courier pickup point and scheduling functionality
 */
interface CourierPickupInterface
{
    /**
     * Get available pickup points
     *
     * @param array{location?: string, city?: string, postal_code?: string, coordinates?: array} $criteria Search criteria
     * @param int $limit Maximum number of results
     * @param float $radius Search radius in kilometers
     * @return array<PickupPointDto> Available pickup points
     * @throws CourierException When fetching pickup points fails
     */
    public function getPickupPoints(
        array $criteria = [],
        int $limit = 50,
        float $radius = 10.0
    ): array;

    /**
     * Get pickup point details by ID
     *
     * @param string $pickupPointId Pickup point identifier
     * @return PickupPointDto Pickup point details
     * @throws CourierException When pickup point not found
     */
    public function getPickupPoint(string $pickupPointId): PickupPointDto;

    /**
     * Schedule pickup for shipments
     *
     * @param PickupScheduleDto $schedule Pickup schedule details
     * @return string Pickup order identifier
     * @throws CourierException When pickup scheduling fails
     */
    public function schedulePickup(PickupScheduleDto $schedule): string;

    /**
     * Cancel scheduled pickup
     *
     * @param string $pickupId Pickup order identifier
     * @return bool True if cancellation successful
     * @throws CourierException When cancellation fails
     */
    public function cancelPickup(string $pickupId): bool;

    /**
     * Get pickup availability for date and location
     *
     * @param string $postalCode Location postal code
     * @param \DateTimeImmutable $date Desired pickup date
     * @return array{available: bool, time_slots: array} Availability information
     * @throws CourierException When checking availability fails
     */
    public function getPickupAvailability(string $postalCode, \DateTimeImmutable $date): array;

    /**
     * Validate pickup point for service type
     *
     * @param string $pickupPointId Pickup point identifier
     * @param string $serviceType Service type code
     * @return bool True if pickup point supports service type
     */
    public function isPickupPointCompatible(string $pickupPointId, string $serviceType): bool;

    /**
     * Search pickup points by coordinates
     *
     * @param float $latitude Latitude coordinate
     * @param float $longitude Longitude coordinate
     * @param float $radius Search radius in kilometers
     * @param int $limit Maximum number of results
     * @return array<PickupPointDto> Nearby pickup points
     * @throws CourierException When search fails
     */
    public function searchPickupPointsByCoordinates(
        float $latitude,
        float $longitude,
        float $radius = 5.0,
        int $limit = 20
    ): array;
}