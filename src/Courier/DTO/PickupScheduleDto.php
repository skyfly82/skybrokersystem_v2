<?php

declare(strict_types=1);

namespace App\Courier\DTO;

/**
 * Pickup schedule request DTO
 */
readonly class PickupScheduleDto
{
    /**
     * @param array<string> $shipmentIds
     */
    public function __construct(
        public array $shipmentIds,
        public \DateTimeImmutable $pickupDate,
        public string $timeSlot,
        public string $contactName,
        public string $contactPhone,
        public string $contactEmail,
        public string $pickupAddress,
        public string $pickupCity,
        public string $pickupPostalCode,
        public string $pickupCountry = 'PL',
        public ?string $specialInstructions = null,
        public bool $requiresSignature = false,
        public array $metadata = [],
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            shipmentIds: $data['shipment_ids'],
            pickupDate: new \DateTimeImmutable($data['pickup_date']),
            timeSlot: $data['time_slot'],
            contactName: $data['contact']['name'],
            contactPhone: $data['contact']['phone'],
            contactEmail: $data['contact']['email'],
            pickupAddress: $data['pickup_address']['street'],
            pickupCity: $data['pickup_address']['city'],
            pickupPostalCode: $data['pickup_address']['postal_code'],
            pickupCountry: $data['pickup_address']['country'] ?? 'PL',
            specialInstructions: $data['special_instructions'] ?? null,
            requiresSignature: $data['requires_signature'] ?? false,
            metadata: $data['metadata'] ?? [],
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'shipment_ids' => $this->shipmentIds,
            'pickup_date' => $this->pickupDate->format('Y-m-d'),
            'time_slot' => $this->timeSlot,
            'contact' => [
                'name' => $this->contactName,
                'phone' => $this->contactPhone,
                'email' => $this->contactEmail,
            ],
            'pickup_address' => [
                'street' => $this->pickupAddress,
                'city' => $this->pickupCity,
                'postal_code' => $this->pickupPostalCode,
                'country' => $this->pickupCountry,
            ],
            'special_instructions' => $this->specialInstructions,
            'requires_signature' => $this->requiresSignature,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Get full pickup address
     */
    public function getFullPickupAddress(): string
    {
        return sprintf(
            '%s, %s %s, %s',
            $this->pickupAddress,
            $this->pickupPostalCode,
            $this->pickupCity,
            $this->pickupCountry
        );
    }

    /**
     * Check if pickup is scheduled for today
     */
    public function isToday(): bool
    {
        $today = new \DateTimeImmutable();
        return $this->pickupDate->format('Y-m-d') === $today->format('Y-m-d');
    }

    /**
     * Check if pickup is in the future
     */
    public function isFuture(): bool
    {
        $now = new \DateTimeImmutable();
        return $this->pickupDate > $now;
    }

    /**
     * Get number of shipments
     */
    public function getShipmentCount(): int
    {
        return count($this->shipmentIds);
    }

    /**
     * Get formatted pickup date
     */
    public function getFormattedPickupDate(string $format = 'd.m.Y'): string
    {
        return $this->pickupDate->format($format);
    }
}