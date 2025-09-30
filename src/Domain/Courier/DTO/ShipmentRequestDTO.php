<?php

declare(strict_types=1);

namespace App\Domain\Courier\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Domain DTO for shipment requests
 */
readonly class ShipmentRequestDTO
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 100)]
        public string $senderName,

        #[Assert\NotBlank]
        #[Assert\Email]
        public string $senderEmail,

        #[Assert\Regex('/^\+?[1-9]\d{1,14}$/')]
        public ?string $senderPhone,

        #[Assert\NotBlank]
        public string $senderAddress,

        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 10)]
        public string $senderPostalCode,

        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 100)]
        public string $senderCity,

        #[Assert\NotBlank]
        #[Assert\Country]
        public string $senderCountryCode,

        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 100)]
        public string $recipientName,

        #[Assert\NotBlank]
        #[Assert\Email]
        public string $recipientEmail,

        #[Assert\Regex('/^\+?[1-9]\d{1,14}$/')]
        public ?string $recipientPhone,

        #[Assert\NotBlank]
        public string $recipientAddress,

        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 10)]
        public string $recipientPostalCode,

        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 100)]
        public string $recipientCity,

        #[Assert\NotBlank]
        #[Assert\Country]
        public string $recipientCountryCode,

        #[Assert\NotBlank]
        #[Assert\Positive]
        public float $weight,

        #[Assert\Positive]
        public ?float $length = null,

        #[Assert\Positive]
        public ?float $width = null,

        #[Assert\Positive]
        public ?float $height = null,

        #[Assert\PositiveOrZero]
        public ?float $declaredValue = null,

        #[Assert\PositiveOrZero]
        public ?float $codAmount = null,

        #[Assert\PositiveOrZero]
        public ?float $insuranceAmount = null,

        #[Assert\Length(max: 100)]
        public ?string $reference = null,

        #[Assert\Length(max: 500)]
        public ?string $description = null,

        #[Assert\Length(max: 1000)]
        public ?string $specialInstructions = null,

        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 50)]
        public ?string $serviceType = 'standard'
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            senderName: $data['senderName'] ?? '',
            senderEmail: $data['senderEmail'] ?? '',
            senderPhone: $data['senderPhone'] ?? null,
            senderAddress: $data['senderAddress'] ?? '',
            senderPostalCode: $data['senderPostalCode'] ?? '',
            senderCity: $data['senderCity'] ?? '',
            senderCountryCode: $data['senderCountryCode'] ?? '',
            recipientName: $data['recipientName'] ?? '',
            recipientEmail: $data['recipientEmail'] ?? '',
            recipientPhone: $data['recipientPhone'] ?? null,
            recipientAddress: $data['recipientAddress'] ?? '',
            recipientPostalCode: $data['recipientPostalCode'] ?? '',
            recipientCity: $data['recipientCity'] ?? '',
            recipientCountryCode: $data['recipientCountryCode'] ?? '',
            weight: (float) ($data['weight'] ?? 0),
            length: isset($data['length']) ? (float) $data['length'] : null,
            width: isset($data['width']) ? (float) $data['width'] : null,
            height: isset($data['height']) ? (float) $data['height'] : null,
            declaredValue: isset($data['declaredValue']) ? (float) $data['declaredValue'] : null,
            codAmount: isset($data['codAmount']) ? (float) $data['codAmount'] : null,
            insuranceAmount: isset($data['insuranceAmount']) ? (float) $data['insuranceAmount'] : null,
            reference: $data['reference'] ?? null,
            description: $data['description'] ?? null,
            specialInstructions: $data['specialInstructions'] ?? null,
            serviceType: $data['serviceType'] ?? 'standard'
        );
    }

    public function toArray(): array
    {
        return [
            'senderName' => $this->senderName,
            'senderEmail' => $this->senderEmail,
            'senderPhone' => $this->senderPhone,
            'senderAddress' => $this->senderAddress,
            'senderPostalCode' => $this->senderPostalCode,
            'senderCity' => $this->senderCity,
            'senderCountryCode' => $this->senderCountryCode,
            'recipientName' => $this->recipientName,
            'recipientEmail' => $this->recipientEmail,
            'recipientPhone' => $this->recipientPhone,
            'recipientAddress' => $this->recipientAddress,
            'recipientPostalCode' => $this->recipientPostalCode,
            'recipientCity' => $this->recipientCity,
            'recipientCountryCode' => $this->recipientCountryCode,
            'weight' => $this->weight,
            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,
            'declaredValue' => $this->declaredValue,
            'codAmount' => $this->codAmount,
            'insuranceAmount' => $this->insuranceAmount,
            'reference' => $this->reference,
            'description' => $this->description,
            'specialInstructions' => $this->specialInstructions,
            'serviceType' => $this->serviceType
        ];
    }
}