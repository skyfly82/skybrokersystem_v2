<?php

declare(strict_types=1);

namespace App\Domain\Courier\DTO;

/**
 * Rating calculation request DTO with comprehensive shipping parameters
 * Migrated from CakePHP array structures to type-safe DTO
 */
readonly class RatingRequestDTO
{
    public function __construct(
        public AddressDTO $originAddress,
        public AddressDTO $destinationAddress,
        public ParcelDetailsDTO $parcelDetails,
        public ?\DateTimeInterface $shipDate = null,
        public ?string $serviceType = null,
        public array $serviceOptions = [],
        public bool $residentialDelivery = false,
        public bool $saturdayDelivery = false,
        public bool $signatureRequired = false,
        public bool $insuranceRequired = false,
        public ?float $insuranceValue = null,
        public bool $cashOnDelivery = false,
        public ?float $codAmount = null,
        public ?string $codCurrency = 'PLN',
        public ?string $accountNumber = null,
        public ?array $customOptions = null,
    ) {}

    /**
     * Create from shipment request
     */
    public static function fromShipmentRequest(ShipmentRequestDTO $shipmentRequest): self
    {
        return new self(
            originAddress: $shipmentRequest->senderAddress,
            destinationAddress: $shipmentRequest->recipientAddress,
            parcelDetails: $shipmentRequest->parcelDetails,
            shipDate: $shipmentRequest->shipDate,
            serviceType: $shipmentRequest->serviceType,
            serviceOptions: $shipmentRequest->serviceOptions,
            residentialDelivery: $shipmentRequest->residentialDelivery,
            saturdayDelivery: $shipmentRequest->saturdayDelivery,
            signatureRequired: $shipmentRequest->signatureRequired,
            insuranceRequired: $shipmentRequest->insuranceRequired,
            insuranceValue: $shipmentRequest->insuranceValue,
            cashOnDelivery: $shipmentRequest->cashOnDelivery,
            codAmount: $shipmentRequest->codAmount,
            codCurrency: $shipmentRequest->codCurrency,
        );
    }

    /**
     * Create from array (for legacy compatibility)
     */
    public static function fromArray(array $data): self
    {
        return new self(
            originAddress: AddressDTO::fromArray($data['origin']),
            destinationAddress: AddressDTO::fromArray($data['destination']),
            parcelDetails: ParcelDetailsDTO::fromArray($data['parcel']),
            shipDate: isset($data['ship_date'])
                ? new \DateTimeImmutable($data['ship_date'])
                : null,
            serviceType: $data['service_type'] ?? null,
            serviceOptions: $data['service_options'] ?? [],
            residentialDelivery: $data['residential_delivery'] ?? false,
            saturdayDelivery: $data['saturday_delivery'] ?? false,
            signatureRequired: $data['signature_required'] ?? false,
            insuranceRequired: $data['insurance_required'] ?? false,
            insuranceValue: $data['insurance_value'] ?? null,
            cashOnDelivery: $data['cash_on_delivery'] ?? false,
            codAmount: $data['cod_amount'] ?? null,
            codCurrency: $data['cod_currency'] ?? 'PLN',
            accountNumber: $data['account_number'] ?? null,
            customOptions: $data['custom_options'] ?? null,
        );
    }

    /**
     * Convert to array for API requests
     */
    public function toArray(): array
    {
        return array_filter([
            'origin' => $this->originAddress->toArray(),
            'destination' => $this->destinationAddress->toArray(),
            'parcel' => $this->parcelDetails->toArray(),
            'ship_date' => $this->shipDate?->format('Y-m-d'),
            'service_type' => $this->serviceType,
            'service_options' => $this->serviceOptions,
            'residential_delivery' => $this->residentialDelivery,
            'saturday_delivery' => $this->saturdayDelivery,
            'signature_required' => $this->signatureRequired,
            'insurance_required' => $this->insuranceRequired,
            'insurance_value' => $this->insuranceValue,
            'cash_on_delivery' => $this->cashOnDelivery,
            'cod_amount' => $this->codAmount,
            'cod_currency' => $this->codCurrency,
            'account_number' => $this->accountNumber,
            'custom_options' => $this->customOptions,
        ], fn($value) => $value !== null && $value !== '' && $value !== []);
    }

    /**
     * Get distance between origin and destination (rough calculation)
     */
    public function getEstimatedDistance(): float
    {
        // Simplified distance calculation - in production, use proper geolocation service
        // This is a placeholder for demonstration
        return 100.0; // km
    }

    /**
     * Check if shipment is domestic
     */
    public function isDomestic(): bool
    {
        return $this->originAddress->country === $this->destinationAddress->country;
    }

    /**
     * Check if shipment is international
     */
    public function isInternational(): bool
    {
        return !$this->isDomestic();
    }

    /**
     * Check if shipment is within EU
     */
    public function isEU(): bool
    {
        return $this->originAddress->isEU() && $this->destinationAddress->isEU();
    }

    /**
     * Get shipping zone classification
     */
    public function getShippingZone(): string
    {
        if ($this->isDomestic()) {
            return 'domestic';
        } elseif ($this->isEU()) {
            return 'eu';
        } else {
            return 'international';
        }
    }

    /**
     * Get ship date or default to tomorrow
     */
    public function getEffectiveShipDate(): \DateTimeInterface
    {
        return $this->shipDate ?? new \DateTimeImmutable('tomorrow');
    }

    /**
     * Check if express service is requested
     */
    public function isExpressService(): bool
    {
        return in_array('express', $this->serviceOptions) ||
               str_contains(strtolower($this->serviceType ?? ''), 'express');
    }

    /**
     * Check if overnight service is requested
     */
    public function isOvernightService(): bool
    {
        return in_array('overnight', $this->serviceOptions) ||
               str_contains(strtolower($this->serviceType ?? ''), 'overnight');
    }

    /**
     * Get total declared value (parcel + insurance)
     */
    public function getTotalDeclaredValue(): float
    {
        $parcelValue = $this->parcelDetails->declaredValue ?? 0;
        $insuranceValue = $this->insuranceRequired ? ($this->insuranceValue ?? 0) : 0;
        $codValue = $this->cashOnDelivery ? ($this->codAmount ?? 0) : 0;

        return max($parcelValue, $insuranceValue, $codValue);
    }

    /**
     * Validate rating request
     */
    public function validate(): array
    {
        $errors = [];

        // Validate addresses
        $originErrors = $this->originAddress->validate();
        if (!empty($originErrors)) {
            $errors = array_merge($errors, array_map(fn($e) => "Origin: {$e}", $originErrors));
        }

        $destinationErrors = $this->destinationAddress->validate();
        if (!empty($destinationErrors)) {
            $errors = array_merge($errors, array_map(fn($e) => "Destination: {$e}", $destinationErrors));
        }

        // Validate parcel details
        $parcelErrors = $this->parcelDetails->validate();
        if (!empty($parcelErrors)) {
            $errors = array_merge($errors, array_map(fn($e) => "Parcel: {$e}", $parcelErrors));
        }

        // Validate ship date
        if ($this->shipDate && $this->shipDate < new \DateTimeImmutable('today')) {
            $errors[] = 'Ship date cannot be in the past';
        }

        // Validate insurance
        if ($this->insuranceRequired && ($this->insuranceValue === null || $this->insuranceValue <= 0)) {
            $errors[] = 'Insurance value must be greater than 0 when insurance is required';
        }

        // Validate COD
        if ($this->cashOnDelivery && ($this->codAmount === null || $this->codAmount <= 0)) {
            $errors[] = 'COD amount must be greater than 0 when COD is enabled';
        }

        return $errors;
    }

    /**
     * Get hash for caching rate calculations
     */
    public function getCacheKey(): string
    {
        $data = [
            'origin_postal' => $this->originAddress->postalCode,
            'origin_country' => $this->originAddress->country,
            'dest_postal' => $this->destinationAddress->postalCode,
            'dest_country' => $this->destinationAddress->country,
            'weight' => $this->parcelDetails->weight,
            'dimensions' => [
                $this->parcelDetails->length,
                $this->parcelDetails->width,
                $this->parcelDetails->height
            ],
            'service' => $this->serviceType,
            'options' => $this->serviceOptions,
            'ship_date' => $this->getEffectiveShipDate()->format('Y-m-d'),
        ];

        return 'rate_' . md5(json_encode($data));
    }
}