<?php

declare(strict_types=1);

namespace App\Courier\Event;

use App\Courier\DTO\{ShipmentRequestDto, ShipmentResponseDto};
use App\Courier\Enum\CourierType;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Event dispatched when a shipment is successfully created
 */
class ShipmentCreatedEvent extends Event
{
    public const NAME = 'courier.shipment.created';

    public function __construct(
        public readonly ShipmentRequestDto $request,
        public readonly ShipmentResponseDto $response,
        public readonly CourierType $courierType,
        public readonly array $metadata = [],
        public readonly \DateTimeImmutable $createdAt = new \DateTimeImmutable()
    ) {
    }

    /**
     * Get shipment summary for logging
     */
    public function getShipmentSummary(): array
    {
        return [
            'shipment_id' => $this->response->id,
            'tracking_number' => $this->response->trackingNumber,
            'courier' => $this->courierType->value,
            'courier_name' => $this->courierType->getDisplayName(),
            'service_type' => $this->request->serviceType->value,
            'origin_country' => $this->request->senderCountry,
            'destination_country' => $this->request->recipientCountry,
            'weight' => $this->request->weight,
            'total_cost' => $this->response->totalCost,
            'currency' => $this->response->currency,
            'is_international' => $this->request->isInternational(),
            'has_cod' => $this->request->hasCashOnDelivery(),
            'has_insurance' => $this->request->hasInsurance(),
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Check if shipment is international
     */
    public function isInternational(): bool
    {
        return $this->request->isInternational();
    }

    /**
     * Check if shipment has cash on delivery
     */
    public function hasCashOnDelivery(): bool
    {
        return $this->request->hasCashOnDelivery();
    }

    /**
     * Check if shipment has insurance
     */
    public function hasInsurance(): bool
    {
        return $this->request->hasInsurance();
    }

    /**
     * Get estimated delivery date if available
     */
    public function getEstimatedDeliveryDate(): ?\DateTimeImmutable
    {
        return $this->response->estimatedDeliveryDate;
    }

    /**
     * Get business metrics for analytics
     */
    public function getBusinessMetrics(): array
    {
        return [
            'revenue' => $this->response->totalCost,
            'weight_shipped' => $this->request->weight,
            'volume_shipped' => $this->request->getVolume(),
            'service_category' => $this->courierType->getCategory()->value,
            'domestic_vs_international' => $this->isInternational() ? 'international' : 'domestic',
            'value_added_services' => [
                'cod' => $this->hasCashOnDelivery(),
                'insurance' => $this->hasInsurance(),
                'pickup_point' => $this->request->isPickupPointDelivery(),
            ],
        ];
    }
}