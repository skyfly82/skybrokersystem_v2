<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CourierRateRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Entity for caching and storing courier rate calculations
 */
#[ORM\Entity(repositoryClass: CourierRateRepository::class)]
#[ORM\Table(name: 'v2_courier_rates')]
#[ORM\Index(columns: ['courier_code'], name: 'idx_courier_code')]
#[ORM\Index(columns: ['from_postal_code'], name: 'idx_from_postal')]
#[ORM\Index(columns: ['to_postal_code'], name: 'idx_to_postal')]
#[ORM\Index(columns: ['service_type'], name: 'idx_service_type')]
#[ORM\Index(columns: ['valid_until'], name: 'idx_valid_until')]
#[ORM\Index(columns: ['created_at'], name: 'idx_created_at')]
class CourierRate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    private string $courierCode;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    private string $serviceType;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^\d{2}-\d{3}$/')]
    private string $fromPostalCode;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^\d{2}-\d{3}$/')]
    private string $toPostalCode;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 3)]
    #[Assert\Range(min: 0.001, max: 99999)]
    private string $weight;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $dimensions = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\Range(min: 0, max: 99999999)]
    private string $price;

    #[ORM\Column(length: 3)]
    #[Assert\Choice(choices: ['PLN', 'EUR', 'USD'])]
    private string $currency = 'PLN';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $deliveryTime = null;

    #[ORM\Column]
    private bool $isAvailable = true;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $additionalServices = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $metadata = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $validUntil;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $cacheKey = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->validUntil = new \DateTimeImmutable('+1 hour');
        $this->additionalServices = [];
        $this->metadata = [];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCourierCode(): string
    {
        return $this->courierCode;
    }

    public function setCourierCode(string $courierCode): static
    {
        $this->courierCode = $courierCode;
        return $this;
    }

    public function getServiceType(): string
    {
        return $this->serviceType;
    }

    public function setServiceType(string $serviceType): static
    {
        $this->serviceType = $serviceType;
        return $this;
    }

    public function getFromPostalCode(): string
    {
        return $this->fromPostalCode;
    }

    public function setFromPostalCode(string $fromPostalCode): static
    {
        $this->fromPostalCode = $fromPostalCode;
        return $this;
    }

    public function getToPostalCode(): string
    {
        return $this->toPostalCode;
    }

    public function setToPostalCode(string $toPostalCode): static
    {
        $this->toPostalCode = $toPostalCode;
        return $this;
    }

    public function getWeight(): string
    {
        return $this->weight;
    }

    public function setWeight(string $weight): static
    {
        $this->weight = $weight;
        return $this;
    }

    public function getDimensions(): ?array
    {
        return $this->dimensions;
    }

    public function setDimensions(?array $dimensions): static
    {
        $this->dimensions = $dimensions;
        return $this;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;
        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = $currency;
        return $this;
    }

    public function getDeliveryTime(): ?string
    {
        return $this->deliveryTime;
    }

    public function setDeliveryTime(?string $deliveryTime): static
    {
        $this->deliveryTime = $deliveryTime;
        return $this;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    public function setIsAvailable(bool $isAvailable): static
    {
        $this->isAvailable = $isAvailable;
        return $this;
    }

    public function getAdditionalServices(): ?array
    {
        return $this->additionalServices;
    }

    public function setAdditionalServices(?array $additionalServices): static
    {
        $this->additionalServices = $additionalServices;
        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): static
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getValidUntil(): \DateTimeImmutable
    {
        return $this->validUntil;
    }

    public function setValidUntil(\DateTimeImmutable $validUntil): static
    {
        $this->validUntil = $validUntil;
        return $this;
    }

    public function getCacheKey(): ?string
    {
        return $this->cacheKey;
    }

    public function setCacheKey(?string $cacheKey): static
    {
        $this->cacheKey = $cacheKey;
        return $this;
    }

    public function isValid(): bool
    {
        return $this->validUntil > new \DateTimeImmutable();
    }

    public function isExpired(): bool
    {
        return !$this->isValid();
    }

    public function extendValidity(int $minutes = 60): static
    {
        $this->validUntil = new \DateTimeImmutable("+{$minutes} minutes");
        return $this;
    }

    public function generateCacheKey(): string
    {
        $components = [
            $this->courierCode,
            $this->serviceType,
            $this->fromPostalCode,
            $this->toPostalCode,
            $this->weight,
            md5(json_encode($this->dimensions))
        ];

        return md5(implode('|', $components));
    }

    public function getPriceAsFloat(): float
    {
        return (float) $this->price;
    }

    public function getWeightAsFloat(): float
    {
        return (float) $this->weight;
    }

    public function getDimensionValue(string $dimension): ?float
    {
        if (!$this->dimensions || !isset($this->dimensions[$dimension])) {
            return null;
        }

        return (float) $this->dimensions[$dimension];
    }

    public function hasAdditionalService(string $service): bool
    {
        return $this->additionalServices && in_array($service, $this->additionalServices, true);
    }

    public function addAdditionalService(string $service): static
    {
        if (!$this->additionalServices) {
            $this->additionalServices = [];
        }

        if (!in_array($service, $this->additionalServices, true)) {
            $this->additionalServices[] = $service;
        }

        return $this;
    }

    public function removeAdditionalService(string $service): static
    {
        if ($this->additionalServices) {
            $this->additionalServices = array_values(
                array_filter($this->additionalServices, fn($s) => $s !== $service)
            );
        }

        return $this;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'courier_code' => $this->courierCode,
            'service_type' => $this->serviceType,
            'from_postal_code' => $this->fromPostalCode,
            'to_postal_code' => $this->toPostalCode,
            'weight' => $this->weight,
            'dimensions' => $this->dimensions,
            'price' => $this->price,
            'currency' => $this->currency,
            'delivery_time' => $this->deliveryTime,
            'is_available' => $this->isAvailable,
            'additional_services' => $this->additionalServices,
            'created_at' => $this->createdAt->format('c'),
            'valid_until' => $this->validUntil->format('c'),
        ];
    }

    public function __toString(): string
    {
        return sprintf(
            '%s %s: %s %s (%s → %s)',
            $this->courierCode,
            $this->serviceType,
            $this->price,
            $this->currency,
            $this->fromPostalCode,
            $this->toPostalCode
        );
    }
}