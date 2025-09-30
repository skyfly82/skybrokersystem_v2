<?php

declare(strict_types=1);

namespace App\Courier\Contracts;

use App\Courier\DTO\{
    ShipmentRequestDto,
    ShipmentResponseDto,
    TrackingDto,
    LabelDto,
    PickupPointDto,
    PickupScheduleDto
};
use App\Courier\Enum\LabelFormat;
use App\Courier\Exception\CourierException;

/**
 * Main courier service interface defining standard operations
 * that all courier implementations must support.
 *
 * This interface follows the adapter pattern to provide
 * consistent API across different courier services.
 */
interface CourierApiInterface
{
    /**
     * Authenticate with the courier service API
     *
     * @return bool True if authentication successful
     * @throws CourierException When authentication fails
     */
    public function authenticate(): bool;

    /**
     * Create a new shipment
     *
     * @param ShipmentRequestDto $request Shipment details
     * @return ShipmentResponseDto Created shipment information
     * @throws CourierException When shipment creation fails
     */
    public function createShipment(ShipmentRequestDto $request): ShipmentResponseDto;

    /**
     * Track shipment by tracking number
     *
     * @param string $trackingNumber Shipment tracking number
     * @return TrackingDto Current tracking information
     * @throws CourierException When tracking fails or shipment not found
     */
    public function trackShipment(string $trackingNumber): TrackingDto;

    /**
     * Generate shipping label
     *
     * @param string $shipmentId Shipment identifier
     * @param LabelFormat $format Label format (PDF, ZPL, PNG)
     * @return LabelDto Generated label data
     * @throws CourierException When label generation fails
     */
    public function generateLabel(string $shipmentId, LabelFormat $format = LabelFormat::PDF): LabelDto;

    /**
     * Cancel shipment
     *
     * @param string $shipmentId Shipment identifier
     * @return bool True if cancellation successful
     * @throws CourierException When cancellation fails
     */
    public function cancelShipment(string $shipmentId): bool;

    /**
     * Get available pickup points
     *
     * @param array $criteria Search criteria (location, city, postal_code)
     * @param int $limit Maximum number of results
     * @return array<PickupPointDto> Available pickup points
     * @throws CourierException When fetching pickup points fails
     */
    public function getPickupPoints(array $criteria = [], int $limit = 50): array;

    /**
     * Schedule pickup for shipments
     *
     * @param PickupScheduleDto $schedule Pickup schedule details
     * @return string Pickup order identifier
     * @throws CourierException When pickup scheduling fails
     */
    public function schedulePickup(PickupScheduleDto $schedule): string;

    /**
     * Get courier service configuration
     *
     * @return array Service configuration details
     */
    public function getConfiguration(): array;

    /**
     * Test connection to courier API
     *
     * @return bool True if connection successful
     */
    public function testConnection(): bool;
}