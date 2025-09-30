<?php

declare(strict_types=1);

namespace App\Courier\Contracts;

use App\Courier\DTO\TrackingDto;
use App\Courier\Exception\CourierException;

/**
 * Interface for courier tracking functionality
 */
interface CourierTrackingInterface
{
    /**
     * Track shipment by tracking number
     *
     * @param string $trackingNumber Shipment tracking number
     * @return TrackingDto Current tracking information
     * @throws CourierException When tracking fails or shipment not found
     */
    public function trackShipment(string $trackingNumber): TrackingDto;

    /**
     * Track multiple shipments
     *
     * @param array<string> $trackingNumbers Multiple tracking numbers
     * @return array<string, TrackingDto> Tracking information keyed by tracking number
     * @throws CourierException When tracking fails
     */
    public function trackMultipleShipments(array $trackingNumbers): array;

    /**
     * Get tracking events history
     *
     * @param string $trackingNumber Shipment tracking number
     * @return array<TrackingEventDto> Chronological list of tracking events
     * @throws CourierException When tracking fails
     */
    public function getTrackingHistory(string $trackingNumber): array;

    /**
     * Subscribe to tracking updates (webhook setup)
     *
     * @param string $trackingNumber Tracking number to monitor
     * @param string $webhookUrl URL to receive updates
     * @return bool True if subscription successful
     * @throws CourierException When subscription fails
     */
    public function subscribeToTracking(string $trackingNumber, string $webhookUrl): bool;

    /**
     * Validate tracking number format
     *
     * @param string $trackingNumber Tracking number to validate
     * @return bool True if format is valid
     */
    public function isValidTrackingNumber(string $trackingNumber): bool;
}