<?php

declare(strict_types=1);

namespace App\Courier\DTO;

use App\Courier\Enum\ServiceType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Universal shipment request DTO
 *
 * Standardized data transfer object for creating shipments across all courier services
 */
readonly class ShipmentRequestDto
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $senderName,

        #[Assert\NotBlank]
        #[Assert\Email]
        public string $senderEmail,

        #[Assert\NotBlank]
        #[Assert\Length(max: 20)]
        public string $senderPhone,

        #[Assert\NotBlank]
        public string $senderStreet,

        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public string $senderCity,

        #[Assert\NotBlank]
        #[Assert\Regex('/^\d{2}-\d{3}$/')]
        public string $senderPostalCode,

        #[Assert\NotBlank]
        #[Assert\Country]
        public string $senderCountry,

        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $recipientName,

        #[Assert\NotBlank]
        #[Assert\Email]
        public string $recipientEmail,

        #[Assert\NotBlank]
        #[Assert\Length(max: 20)]
        public string $recipientPhone,

        #[Assert\NotBlank]
        public string $recipientStreet,

        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public string $recipientCity,

        #[Assert\NotBlank]
        #[Assert\Regex('/^\d{2}-\d{3}$/')]
        public string $recipientPostalCode,

        #[Assert\NotBlank]
        #[Assert\Country]
        public string $recipientCountry,

        #[Assert\NotBlank]
        public ServiceType $serviceType,

        #[Assert\Positive]
        #[Assert\Range(min: 0.1, max: 1000)]
        public float $weight,

        #[Assert\Positive]
        #[Assert\Range(min: 1, max: 200)]
        public float $length,

        #[Assert\Positive]
        #[Assert\Range(min: 1, max: 200)]
        public float $width,

        #[Assert\Positive]
        #[Assert\Range(min: 1, max: 200)]
        public float $height,

        #[Assert\Length(max: 500)]
        public ?string $description = null,

        #[Assert\Length(max: 100)]
        public ?string $reference = null,

        #[Assert\PositiveOrZero]
        public ?float $declaredValue = null,

        #[Assert\PositiveOrZero]
        public ?float $codAmount = null,

        #[Assert\Currency]
        public string $currency = 'PLN',

        #[Assert\PositiveOrZero]
        public ?float $insuranceAmount = null,

        public ?string $pickupPointId = null,

        public ?string $deliveryInstructions = null,

        public array $additionalServices = [],

        public array $customsData = [],
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            senderName: $data['sender']['name'] ?? '',
            senderEmail: $data['sender']['email'] ?? '',
            senderPhone: $data['sender']['phone'] ?? '',
            senderStreet: $data['sender']['street'] ?? '',
            senderCity: $data['sender']['city'] ?? '',
            senderPostalCode: $data['sender']['postal_code'] ?? '',
            senderCountry: $data['sender']['country'] ?? 'PL',
            recipientName: $data['recipient']['name'] ?? '',
            recipientEmail: $data['recipient']['email'] ?? '',
            recipientPhone: $data['recipient']['phone'] ?? '',
            recipientStreet: $data['recipient']['street'] ?? '',
            recipientCity: $data['recipient']['city'] ?? '',
            recipientPostalCode: $data['recipient']['postal_code'] ?? '',
            recipientCountry: $data['recipient']['country'] ?? 'PL',
            serviceType: isset($data['service_type'])
                ? ServiceType::from($data['service_type'])
                : ServiceType::STANDARD,
            weight: (float) ($data['package']['weight'] ?? 0.0),
            length: (float) ($data['package']['length'] ?? 0.0),
            width: (float) ($data['package']['width'] ?? 0.0),
            height: (float) ($data['package']['height'] ?? 0.0),
            description: $data['package']['description'] ?? null,
            reference: $data['reference'] ?? null,
            declaredValue: isset($data['declared_value']) ? (float) $data['declared_value'] : null,
            codAmount: isset($data['cod_amount']) ? (float) $data['cod_amount'] : null,
            currency: $data['currency'] ?? 'PLN',
            insuranceAmount: isset($data['insurance_amount']) ? (float) $data['insurance_amount'] : null,
            pickupPointId: $data['pickup_point_id'] ?? null,
            deliveryInstructions: $data['delivery_instructions'] ?? null,
            additionalServices: $data['additional_services'] ?? [],
            customsData: $data['customs_data'] ?? [],
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'sender' => [
                'name' => $this->senderName,
                'email' => $this->senderEmail,
                'phone' => $this->senderPhone,
                'street' => $this->senderStreet,
                'city' => $this->senderCity,
                'postal_code' => $this->senderPostalCode,
                'country' => $this->senderCountry,
            ],
            'recipient' => [
                'name' => $this->recipientName,
                'email' => $this->recipientEmail,
                'phone' => $this->recipientPhone,
                'street' => $this->recipientStreet,
                'city' => $this->recipientCity,
                'postal_code' => $this->recipientPostalCode,
                'country' => $this->recipientCountry,
            ],
            'service_type' => $this->serviceType->value,
            'package' => [
                'weight' => $this->weight,
                'length' => $this->length,
                'width' => $this->width,
                'height' => $this->height,
                'description' => $this->description,
            ],
            'reference' => $this->reference,
            'declared_value' => $this->declaredValue,
            'cod_amount' => $this->codAmount,
            'currency' => $this->currency,
            'insurance_amount' => $this->insuranceAmount,
            'pickup_point_id' => $this->pickupPointId,
            'delivery_instructions' => $this->deliveryInstructions,
            'additional_services' => $this->additionalServices,
            'customs_data' => $this->customsData,
        ];
    }

    /**
     * Check if shipment is international
     */
    public function isInternational(): bool
    {
        return $this->senderCountry !== $this->recipientCountry;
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
     * Check if delivery to pickup point
     */
    public function isPickupPointDelivery(): bool
    {
        return $this->serviceType->requiresPickupPoint() && $this->pickupPointId !== null;
    }

    /**
     * Calculate package volume in cm³
     */
    public function getVolume(): float
    {
        return $this->length * $this->width * $this->height;
    }

    /**
     * Get volumetric weight (standard: volume / 5000)
     */
    public function getVolumetricWeight(): float
    {
        return $this->getVolume() / 5000;
    }

    /**
     * Get billable weight (higher of actual or volumetric)
     */
    public function getBillableWeight(): float
    {
        return max($this->weight, $this->getVolumetricWeight());
    }
}