<?php

declare(strict_types=1);

namespace App\Courier\DTO;

use App\Courier\Enum\CourierType;

/**
 * Pickup point/locker information DTO
 */
readonly class PickupPointDto
{
    /**
     * @param array<string> $services
     * @param array<OpeningHourDto> $openingHours
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $type,
        public CourierType $courierType,
        public string $street,
        public string $city,
        public string $postalCode,
        public string $country,
        public float $latitude,
        public float $longitude,
        public bool $isActive,
        public array $services = [],
        public array $openingHours = [],
        public ?string $description = null,
        public ?string $accessInstructions = null,
        public ?int $maxWeight = null,
        public ?array $maxDimensions = null,
        public ?string $phone = null,
        public array $metadata = [],
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        $openingHours = array_map(
            fn(array $hourData) => OpeningHourDto::fromArray($hourData),
            $data['opening_hours'] ?? []
        );

        return new self(
            id: $data['id'],
            name: $data['name'],
            type: $data['type'],
            courierType: CourierType::from($data['courier_type']),
            street: $data['address']['street'],
            city: $data['address']['city'],
            postalCode: $data['address']['postal_code'],
            country: $data['address']['country'] ?? 'PL',
            latitude: (float) $data['location']['latitude'],
            longitude: (float) $data['location']['longitude'],
            isActive: $data['is_active'] ?? true,
            services: $data['services'] ?? [],
            openingHours: $openingHours,
            description: $data['description'] ?? null,
            accessInstructions: $data['access_instructions'] ?? null,
            maxWeight: isset($data['max_weight']) ? (int) $data['max_weight'] : null,
            maxDimensions: $data['max_dimensions'] ?? null,
            phone: $data['phone'] ?? null,
            metadata: $data['metadata'] ?? [],
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'courier_type' => $this->courierType->value,
            'address' => [
                'street' => $this->street,
                'city' => $this->city,
                'postal_code' => $this->postalCode,
                'country' => $this->country,
            ],
            'location' => [
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
            ],
            'is_active' => $this->isActive,
            'services' => $this->services,
            'opening_hours' => array_map(fn(OpeningHourDto $hour) => $hour->toArray(), $this->openingHours),
            'description' => $this->description,
            'access_instructions' => $this->accessInstructions,
            'max_weight' => $this->maxWeight,
            'max_dimensions' => $this->maxDimensions,
            'phone' => $this->phone,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Get full address as string
     */
    public function getFullAddress(): string
    {
        return sprintf('%s, %s %s', $this->street, $this->postalCode, $this->city);
    }

    /**
     * Calculate distance from given coordinates (in kilometers)
     */
    public function getDistanceFrom(float $latitude, float $longitude): float
    {
        $earthRadius = 6371; // Earth's radius in kilometers

        $latFrom = deg2rad($latitude);
        $lonFrom = deg2rad($longitude);
        $latTo = deg2rad($this->latitude);
        $lonTo = deg2rad($this->longitude);

        $latDiff = $latTo - $latFrom;
        $lonDiff = $lonTo - $lonFrom;

        $a = sin($latDiff / 2) * sin($latDiff / 2) +
            cos($latFrom) * cos($latTo) *
            sin($lonDiff / 2) * sin($lonDiff / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Check if pickup point supports service
     */
    public function supportsService(string $service): bool
    {
        return in_array($service, $this->services, true);
    }

    /**
     * Check if pickup point can handle package
     */
    public function canHandlePackage(float $weight, ?array $dimensions = null): bool
    {
        if ($this->maxWeight !== null && $weight > $this->maxWeight) {
            return false;
        }

        if ($this->maxDimensions !== null && $dimensions !== null) {
            return $dimensions['length'] <= $this->maxDimensions['length'] &&
                   $dimensions['width'] <= $this->maxDimensions['width'] &&
                   $dimensions['height'] <= $this->maxDimensions['height'];
        }

        return true;
    }

    /**
     * Check if pickup point is currently open
     */
    public function isCurrentlyOpen(): bool
    {
        $now = new \DateTimeImmutable();
        $dayOfWeek = (int) $now->format('w'); // 0 = Sunday, 6 = Saturday
        $currentTime = $now->format('H:i');

        foreach ($this->openingHours as $hours) {
            if ($hours->dayOfWeek === $dayOfWeek &&
                $currentTime >= $hours->openTime &&
                $currentTime <= $hours->closeTime) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get opening hours for specific day
     */
    public function getOpeningHoursForDay(int $dayOfWeek): ?OpeningHourDto
    {
        foreach ($this->openingHours as $hours) {
            if ($hours->dayOfWeek === $dayOfWeek) {
                return $hours;
            }
        }

        return null;
    }
}