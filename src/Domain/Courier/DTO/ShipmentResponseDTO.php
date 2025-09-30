<?php

declare(strict_types=1);

namespace App\Domain\Courier\DTO;

use DateTimeImmutable;

/**
 * Domain DTO for shipment responses
 */
readonly class ShipmentResponseDTO
{
    public function __construct(
        public string $trackingNumber,
        public string $shipmentId,
        public string $status = 'pending',
        public ?string $labelUrl = null,
        public ?float $totalCost = null,
        public string $currency = 'PLN',
        public ?string $estimatedDelivery = null,
        public ?string $courierReference = null,
        public array $additionalData = []
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            trackingNumber: $data['trackingNumber'] ?? '',
            shipmentId: $data['shipmentId'] ?? '',
            status: $data['status'] ?? 'pending',
            labelUrl: $data['labelUrl'] ?? null,
            totalCost: isset($data['totalCost']) ? (float) $data['totalCost'] : null,
            currency: $data['currency'] ?? 'PLN',
            estimatedDelivery: $data['estimatedDelivery'] ?? null,
            courierReference: $data['courierReference'] ?? null,
            additionalData: $data['additionalData'] ?? []
        );
    }

    public function toArray(): array
    {
        return [
            'trackingNumber' => $this->trackingNumber,
            'shipmentId' => $this->shipmentId,
            'status' => $this->status,
            'labelUrl' => $this->labelUrl,
            'totalCost' => $this->totalCost,
            'currency' => $this->currency,
            'estimatedDelivery' => $this->estimatedDelivery,
            'courierReference' => $this->courierReference,
            'additionalData' => $this->additionalData
        ];
    }
}