<?php

namespace App\Courier\InPost\DTO;

class ShipmentDTO
{
    private string $trackingNumber;
    private string $status;
    private ?string $pickupPoint;
    private \DateTimeImmutable $createdAt;
    private ?float $price;

    public function __construct(
        string $trackingNumber,
        string $status,
        \DateTimeImmutable $createdAt,
        ?string $pickupPoint = null,
        ?float $price = null
    ) {
        $this->trackingNumber = $trackingNumber;
        $this->status = $status;
        $this->createdAt = $createdAt;
        $this->pickupPoint = $pickupPoint;
        $this->price = $price;
    }

    public function getTrackingNumber(): string
    {
        return $this->trackingNumber;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getPickupPoint(): ?string
    {
        return $this->pickupPoint;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }
}