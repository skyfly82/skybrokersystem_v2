<?php

declare(strict_types=1);

namespace App\Courier\DTO;

use App\Courier\Enum\{CourierType, ShipmentStatus};

/**
 * Shipment tracking information DTO
 */
readonly class TrackingDto
{
    /**
     * @param array<TrackingEventDto> $events
     */
    public function __construct(
        public string $trackingNumber,
        public CourierType $courierType,
        public ShipmentStatus $currentStatus,
        public \DateTimeImmutable $lastUpdated,
        public array $events = [],
        public ?string $location = null,
        public ?\DateTimeImmutable $estimatedDelivery = null,
        public ?\DateTimeImmutable $actualDelivery = null,
        public ?string $recipientName = null,
        public ?string $pickupPointName = null,
        public ?string $pickupPointAddress = null,
        public array $metadata = [],
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        $events = array_map(
            fn(array $eventData) => TrackingEventDto::fromArray($eventData),
            $data['events'] ?? []
        );

        return new self(
            trackingNumber: $data['tracking_number'],
            courierType: CourierType::from($data['courier_type']),
            currentStatus: ShipmentStatus::from($data['current_status']),
            lastUpdated: new \DateTimeImmutable($data['last_updated']),
            events: $events,
            location: $data['location'] ?? null,
            estimatedDelivery: isset($data['estimated_delivery'])
                ? new \DateTimeImmutable($data['estimated_delivery'])
                : null,
            actualDelivery: isset($data['actual_delivery'])
                ? new \DateTimeImmutable($data['actual_delivery'])
                : null,
            recipientName: $data['recipient_name'] ?? null,
            pickupPointName: $data['pickup_point_name'] ?? null,
            pickupPointAddress: $data['pickup_point_address'] ?? null,
            metadata: $data['metadata'] ?? [],
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'tracking_number' => $this->trackingNumber,
            'courier_type' => $this->courierType->value,
            'current_status' => $this->currentStatus->value,
            'last_updated' => $this->lastUpdated->format('c'),
            'events' => array_map(fn(TrackingEventDto $event) => $event->toArray(), $this->events),
            'location' => $this->location,
            'estimated_delivery' => $this->estimatedDelivery?->format('c'),
            'actual_delivery' => $this->actualDelivery?->format('c'),
            'recipient_name' => $this->recipientName,
            'pickup_point_name' => $this->pickupPointName,
            'pickup_point_address' => $this->pickupPointAddress,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Get the most recent tracking event
     */
    public function getLatestEvent(): ?TrackingEventDto
    {
        return !empty($this->events) ? $this->events[0] : null;
    }

    /**
     * Check if shipment is delivered
     */
    public function isDelivered(): bool
    {
        return $this->currentStatus->isCompleted();
    }

    /**
     * Check if shipment is in transit
     */
    public function isInTransit(): bool
    {
        return $this->currentStatus->isInProgress();
    }

    /**
     * Check if there's a delivery problem
     */
    public function hasDeliveryProblem(): bool
    {
        return $this->currentStatus->isFailed();
    }

    /**
     * Get status description
     */
    public function getStatusDescription(): string
    {
        return $this->currentStatus->getDescription();
    }

    /**
     * Get events for a specific date
     */
    public function getEventsForDate(\DateTimeImmutable $date): array
    {
        return array_filter(
            $this->events,
            fn(TrackingEventDto $event) => $event->timestamp->format('Y-m-d') === $date->format('Y-m-d')
        );
    }

    /**
     * Get delivery progress percentage (0-100)
     */
    public function getDeliveryProgress(): int
    {
        return match ($this->currentStatus) {
            ShipmentStatus::CREATED => 5,
            ShipmentStatus::CONFIRMED => 10,
            ShipmentStatus::DISPATCHED => 25,
            ShipmentStatus::IN_TRANSIT => 50,
            ShipmentStatus::OUT_FOR_DELIVERY, ShipmentStatus::READY_FOR_PICKUP => 80,
            ShipmentStatus::DELIVERED, ShipmentStatus::PICKED_UP => 100,
            default => 0,
        };
    }
}