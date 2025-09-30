<?php

declare(strict_types=1);

namespace App\Courier\DTO;

use App\Courier\Enum\{CourierType, ShipmentStatus, ServiceType};

/**
 * Shipment creation response DTO
 */
readonly class ShipmentResponseDto
{
    public function __construct(
        public string $shipmentId,
        public string $trackingNumber,
        public CourierType $courierType,
        public ServiceType $serviceType,
        public ShipmentStatus $status,
        public float $totalCost,
        public string $currency,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $estimatedDelivery = null,
        public ?string $labelUrl = null,
        public ?string $externalId = null,
        public array $metadata = [],
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            shipmentId: $data['shipment_id'],
            trackingNumber: $data['tracking_number'],
            courierType: CourierType::from($data['courier_type']),
            serviceType: ServiceType::from($data['service_type']),
            status: ShipmentStatus::from($data['status']),
            totalCost: (float) $data['total_cost'],
            currency: $data['currency'],
            createdAt: new \DateTimeImmutable($data['created_at']),
            estimatedDelivery: isset($data['estimated_delivery'])
                ? new \DateTimeImmutable($data['estimated_delivery'])
                : null,
            labelUrl: $data['label_url'] ?? null,
            externalId: $data['external_id'] ?? null,
            metadata: $data['metadata'] ?? [],
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'shipment_id' => $this->shipmentId,
            'tracking_number' => $this->trackingNumber,
            'courier_type' => $this->courierType->value,
            'service_type' => $this->serviceType->value,
            'status' => $this->status->value,
            'total_cost' => $this->totalCost,
            'currency' => $this->currency,
            'created_at' => $this->createdAt->format('c'),
            'estimated_delivery' => $this->estimatedDelivery?->format('c'),
            'label_url' => $this->labelUrl,
            'external_id' => $this->externalId,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Check if shipment was successfully created
     */
    public function isSuccessful(): bool
    {
        return !empty($this->shipmentId) && !empty($this->trackingNumber);
    }

    /**
     * Get formatted cost with currency
     */
    public function getFormattedCost(): string
    {
        return number_format($this->totalCost, 2) . ' ' . $this->currency;
    }

    /**
     * Get days until estimated delivery
     */
    public function getDaysUntilDelivery(): ?int
    {
        if ($this->estimatedDelivery === null) {
            return null;
        }

        $now = new \DateTimeImmutable();
        $diff = $now->diff($this->estimatedDelivery);

        return $diff->invert ? 0 : $diff->days;
    }
}