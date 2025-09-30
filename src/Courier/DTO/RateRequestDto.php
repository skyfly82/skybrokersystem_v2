<?php

declare(strict_types=1);

namespace App\Courier\DTO;

use App\Courier\Enum\ServiceType;
use DateTimeImmutable;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Rate calculation request DTO
 */
readonly class RateRequestDto
{
    public function __construct(
        #[Assert\Valid]
        public AddressDto $senderAddress,

        #[Assert\Valid]
        public AddressDto $recipientAddress,

        #[Assert\Valid]
        public ParcelDto $parcel,

        #[Assert\NotNull]
        public ServiceType $serviceType,

        public ?DateTimeImmutable $shipDate = null,

        public bool $saturdayDelivery = false,
        public bool $signatureRequired = false,
        public bool $adultSignature = false,

        #[Assert\PositiveOrZero]
        public ?float $codAmount = null,

        #[Assert\PositiveOrZero]
        public ?float $insuranceAmount = null,

        public array $additionalServices = [],
        public array $metadata = []
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            senderAddress: AddressDto::fromArray($data['sender'] ?? []),
            recipientAddress: AddressDto::fromArray($data['recipient'] ?? []),
            parcel: ParcelDto::fromArray($data['parcel'] ?? []),
            serviceType: ServiceType::from($data['service_type'] ?? ServiceType::STANDARD->value),
            shipDate: isset($data['ship_date'])
                ? new DateTimeImmutable($data['ship_date'])
                : null,
            saturdayDelivery: (bool) ($data['saturday_delivery'] ?? false),
            signatureRequired: (bool) ($data['signature_required'] ?? false),
            adultSignature: (bool) ($data['adult_signature'] ?? false),
            codAmount: isset($data['cod_amount']) ? (float) $data['cod_amount'] : null,
            insuranceAmount: isset($data['insurance_amount']) ? (float) $data['insurance_amount'] : null,
            additionalServices: $data['additional_services'] ?? [],
            metadata: $data['metadata'] ?? []
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'sender' => $this->senderAddress->toArray(),
            'recipient' => $this->recipientAddress->toArray(),
            'parcel' => $this->parcel->toArray(),
            'service_type' => $this->serviceType->value,
            'ship_date' => $this->shipDate?->format('Y-m-d'),
            'saturday_delivery' => $this->saturdayDelivery,
            'signature_required' => $this->signatureRequired,
            'adult_signature' => $this->adultSignature,
            'cod_amount' => $this->codAmount,
            'insurance_amount' => $this->insuranceAmount,
            'additional_services' => $this->additionalServices,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Check if this is an international shipment
     */
    public function isInternational(): bool
    {
        return $this->senderAddress->country !== $this->recipientAddress->country;
    }

    /**
     * Get effective ship date (today if not specified)
     */
    public function getEffectiveShipDate(): DateTimeImmutable
    {
        return $this->shipDate ?? new DateTimeImmutable();
    }

    /**
     * Check if cash on delivery is requested
     */
    public function hasCashOnDelivery(): bool
    {
        return $this->codAmount !== null && $this->codAmount > 0;
    }

    /**
     * Check if insurance is requested
     */
    public function hasInsurance(): bool
    {
        return $this->insuranceAmount !== null && $this->insuranceAmount > 0;
    }

    /**
     * Get total declared value for customs
     */
    public function getTotalDeclaredValue(): float
    {
        return max(
            $this->parcel->declaredValue ?? 0,
            $this->codAmount ?? 0,
            $this->insuranceAmount ?? 0
        );
    }

    /**
     * Get service complexity score for pricing calculations
     */
    public function getServiceComplexity(): float
    {
        $complexity = 1.0;

        // International shipping
        if ($this->isInternational()) {
            $complexity += 0.5;
        }

        // Special delivery requirements
        if ($this->saturdayDelivery) {
            $complexity += 0.3;
        }

        if ($this->signatureRequired || $this->adultSignature) {
            $complexity += 0.2;
        }

        // Value-added services
        if ($this->hasCashOnDelivery()) {
            $complexity += 0.3;
        }

        if ($this->hasInsurance()) {
            $complexity += 0.1;
        }

        // Additional services
        $complexity += count($this->additionalServices) * 0.1;

        // Package complexity
        $complexity *= $this->parcel->getShippingComplexity();

        return $complexity;
    }

    /**
     * Get estimated delivery time in business days
     */
    public function getEstimatedDeliveryDays(): int
    {
        if ($this->isInternational()) {
            return match ($this->serviceType) {
                ServiceType::EXPRESS => 2,
                ServiceType::PRIORITY => 3,
                ServiceType::STANDARD => 7,
                default => 5,
            };
        }

        return match ($this->serviceType) {
            ServiceType::SAME_DAY => 0,
            ServiceType::EXPRESS => 1,
            ServiceType::PRIORITY => 2,
            ServiceType::STANDARD => 3,
            default => 2,
        };
    }

    /**
     * Create copy with updated fields
     */
    public function with(array $updates): self
    {
        return new self(
            senderAddress: isset($updates['sender'])
                ? AddressDto::fromArray($updates['sender'])
                : $this->senderAddress,
            recipientAddress: isset($updates['recipient'])
                ? AddressDto::fromArray($updates['recipient'])
                : $this->recipientAddress,
            parcel: isset($updates['parcel'])
                ? ParcelDto::fromArray($updates['parcel'])
                : $this->parcel,
            serviceType: isset($updates['service_type'])
                ? ServiceType::from($updates['service_type'])
                : $this->serviceType,
            shipDate: isset($updates['ship_date'])
                ? new DateTimeImmutable($updates['ship_date'])
                : $this->shipDate,
            saturdayDelivery: $updates['saturday_delivery'] ?? $this->saturdayDelivery,
            signatureRequired: $updates['signature_required'] ?? $this->signatureRequired,
            adultSignature: $updates['adult_signature'] ?? $this->adultSignature,
            codAmount: $updates['cod_amount'] ?? $this->codAmount,
            insuranceAmount: $updates['insurance_amount'] ?? $this->insuranceAmount,
            additionalServices: $updates['additional_services'] ?? $this->additionalServices,
            metadata: $updates['metadata'] ?? $this->metadata
        );
    }
}