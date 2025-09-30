<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CourierPickupPointRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Entity for storing courier pickup points/lockers
 */
#[ORM\Entity(repositoryClass: CourierPickupPointRepository::class)]
#[ORM\Table(name: 'v2_courier_pickup_points')]
#[ORM\Index(columns: ['courier_code'], name: 'idx_courier_code')]
#[ORM\Index(columns: ['postal_code'], name: 'idx_postal_code')]
#[ORM\Index(columns: ['city'], name: 'idx_city')]
#[ORM\Index(columns: ['is_active'], name: 'idx_is_active')]
#[ORM\Index(columns: ['latitude', 'longitude'], name: 'idx_coordinates')]
#[ORM\UniqueConstraint(name: 'unique_courier_external_id', columns: ['courier_code', 'external_id'])]
class CourierPickupPoint
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    private string $courierCode;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $externalId;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private string $name;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private string $address;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    private string $postalCode;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $city;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private string $country = 'Poland';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 8, nullable: true)]
    #[Assert\Range(min: -90, max: 90)]
    private ?string $latitude = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 11, scale: 8, nullable: true)]
    #[Assert\Range(min: -180, max: 180)]
    private ?string $longitude = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $pointType = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $openingHours = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $supportedServices = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $specifications = null;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column]
    private bool $isAvailable = true;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $metadata = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastSyncAt = null;

    // Computed field for distance (not persisted)
    private ?float $distance = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->openingHours = [];
        $this->supportedServices = [];
        $this->specifications = [];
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
        $this->markAsUpdated();
        return $this;
    }

    public function getExternalId(): string
    {
        return $this->externalId;
    }

    public function setExternalId(string $externalId): static
    {
        $this->externalId = $externalId;
        $this->markAsUpdated();
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        $this->markAsUpdated();
        return $this;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = $address;
        $this->markAsUpdated();
        return $this;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function setPostalCode(string $postalCode): static
    {
        $this->postalCode = $postalCode;
        $this->markAsUpdated();
        return $this;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): static
    {
        $this->city = $city;
        $this->markAsUpdated();
        return $this;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): static
    {
        $this->country = $country;
        $this->markAsUpdated();
        return $this;
    }

    public function getLatitude(): ?string
    {
        return $this->latitude;
    }

    public function setLatitude(?string $latitude): static
    {
        $this->latitude = $latitude;
        $this->markAsUpdated();
        return $this;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude;
    }

    public function setLongitude(?string $longitude): static
    {
        $this->longitude = $longitude;
        $this->markAsUpdated();
        return $this;
    }

    public function getPointType(): ?string
    {
        return $this->pointType;
    }

    public function setPointType(?string $pointType): static
    {
        $this->pointType = $pointType;
        $this->markAsUpdated();
        return $this;
    }

    public function getOpeningHours(): ?array
    {
        return $this->openingHours;
    }

    public function setOpeningHours(?array $openingHours): static
    {
        $this->openingHours = $openingHours;
        $this->markAsUpdated();
        return $this;
    }

    public function getSupportedServices(): ?array
    {
        return $this->supportedServices;
    }

    public function setSupportedServices(?array $supportedServices): static
    {
        $this->supportedServices = $supportedServices;
        $this->markAsUpdated();
        return $this;
    }

    public function getSpecifications(): ?array
    {
        return $this->specifications;
    }

    public function setSpecifications(?array $specifications): static
    {
        $this->specifications = $specifications;
        $this->markAsUpdated();
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        $this->markAsUpdated();
        return $this;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    public function setIsAvailable(bool $isAvailable): static
    {
        $this->isAvailable = $isAvailable;
        $this->markAsUpdated();
        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): static
    {
        $this->metadata = $metadata;
        $this->markAsUpdated();
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getLastSyncAt(): ?\DateTimeImmutable
    {
        return $this->lastSyncAt;
    }

    public function markAsSynced(): static
    {
        $this->lastSyncAt = new \DateTimeImmutable();
        $this->markAsUpdated();
        return $this;
    }

    public function getDistance(): ?float
    {
        return $this->distance;
    }

    public function setDistance(?float $distance): static
    {
        $this->distance = $distance;
        return $this;
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function getLatitudeAsFloat(): ?float
    {
        return $this->latitude ? (float) $this->latitude : null;
    }

    public function getLongitudeAsFloat(): ?float
    {
        return $this->longitude ? (float) $this->longitude : null;
    }

    public function supportsService(string $service): bool
    {
        return $this->supportedServices && in_array($service, $this->supportedServices, true);
    }

    public function addSupportedService(string $service): static
    {
        if (!$this->supportedServices) {
            $this->supportedServices = [];
        }

        if (!in_array($service, $this->supportedServices, true)) {
            $this->supportedServices[] = $service;
            $this->markAsUpdated();
        }

        return $this;
    }

    public function removeSupportedService(string $service): static
    {
        if ($this->supportedServices) {
            $this->supportedServices = array_values(
                array_filter($this->supportedServices, fn($s) => $s !== $service)
            );
            $this->markAsUpdated();
        }

        return $this;
    }

    public function getOpeningHoursForDay(string $day): ?array
    {
        return $this->openingHours[$day] ?? null;
    }

    public function setOpeningHoursForDay(string $day, ?array $hours): static
    {
        if (!$this->openingHours) {
            $this->openingHours = [];
        }

        if ($hours === null) {
            unset($this->openingHours[$day]);
        } else {
            $this->openingHours[$day] = $hours;
        }

        $this->markAsUpdated();
        return $this;
    }

    public function isOpenAt(\DateTimeInterface $dateTime): bool
    {
        if (!$this->openingHours) {
            return true; // Assume 24/7 if no opening hours set
        }

        $dayName = strtolower($dateTime->format('l'));
        $dayHours = $this->getOpeningHoursForDay($dayName);

        if (!$dayHours) {
            return false; // Closed on this day
        }

        $currentTime = $dateTime->format('H:i');

        foreach ($dayHours as $period) {
            if (isset($period['open']) && isset($period['close'])) {
                if ($currentTime >= $period['open'] && $currentTime <= $period['close']) {
                    return true;
                }
            }
        }

        return false;
    }

    public function getFullAddress(): string
    {
        return implode(', ', array_filter([
            $this->address,
            $this->postalCode,
            $this->city,
            $this->country !== 'Poland' ? $this->country : null,
        ]));
    }

    public function toArray(bool $includeCoordinates = true): array
    {
        $data = [
            'id' => $this->id,
            'courier_code' => $this->courierCode,
            'external_id' => $this->externalId,
            'name' => $this->name,
            'address' => $this->address,
            'postal_code' => $this->postalCode,
            'city' => $this->city,
            'country' => $this->country,
            'point_type' => $this->pointType,
            'opening_hours' => $this->openingHours,
            'supported_services' => $this->supportedServices,
            'specifications' => $this->specifications,
            'is_active' => $this->isActive,
            'is_available' => $this->isAvailable,
            'created_at' => $this->createdAt->format('c'),
            'updated_at' => $this->updatedAt?->format('c'),
        ];

        if ($includeCoordinates && $this->hasCoordinates()) {
            $data['coordinates'] = [
                'latitude' => $this->getLatitudeAsFloat(),
                'longitude' => $this->getLongitudeAsFloat(),
            ];
        }

        if ($this->distance !== null) {
            $data['distance'] = $this->distance;
        }

        return $data;
    }

    private function markAsUpdated(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return sprintf('%s - %s (%s)', $this->courierCode, $this->name, $this->city);
    }
}