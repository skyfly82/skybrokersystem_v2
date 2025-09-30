<?php

declare(strict_types=1);

namespace App\Domain\Courier\DTO;

/**
 * Parcel details DTO with comprehensive measurements and properties
 * Migrated from CakePHP array structures to type-safe DTO
 */
readonly class ParcelDetailsDTO
{
    public function __construct(
        public float $weight, // in kg
        public float $length, // in cm
        public float $width,  // in cm
        public float $height, // in cm
        public ?string $description = null,
        public ?float $declaredValue = null,
        public ?string $currency = 'PLN',
        public ?string $category = null,
        public ?string $sku = null,
        public int $quantity = 1,
        public bool $fragile = false,
        public bool $hazardous = false,
        public ?string $hazardousType = null,
        public ?array $contents = null, // Array of individual items
    ) {}

    /**
     * Create from array (for legacy compatibility)
     */
    public static function fromArray(array $data): self
    {
        return new self(
            weight: (float) ($data['weight'] ?? 0),
            length: (float) ($data['length'] ?? 0),
            width: (float) ($data['width'] ?? 0),
            height: (float) ($data['height'] ?? 0),
            description: $data['description'] ?? null,
            declaredValue: isset($data['declared_value']) ? (float) $data['declared_value'] : null,
            currency: $data['currency'] ?? 'PLN',
            category: $data['category'] ?? null,
            sku: $data['sku'] ?? null,
            quantity: (int) ($data['quantity'] ?? 1),
            fragile: (bool) ($data['fragile'] ?? false),
            hazardous: (bool) ($data['hazardous'] ?? false),
            hazardousType: $data['hazardous_type'] ?? null,
            contents: $data['contents'] ?? null,
        );
    }

    /**
     * Convert to array for API requests
     */
    public function toArray(): array
    {
        return array_filter([
            'weight' => $this->weight,
            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,
            'description' => $this->description,
            'declared_value' => $this->declaredValue,
            'currency' => $this->currency,
            'category' => $this->category,
            'sku' => $this->sku,
            'quantity' => $this->quantity,
            'fragile' => $this->fragile,
            'hazardous' => $this->hazardous,
            'hazardous_type' => $this->hazardousType,
            'contents' => $this->contents,
        ], fn($value) => $value !== null && $value !== '');
    }

    /**
     * Calculate volumetric weight (for pricing)
     */
    public function getVolumetricWeight(int $divisor = 5000): float
    {
        $volumeCm3 = $this->length * $this->width * $this->height;
        return $volumeCm3 / $divisor; // Standard air cargo divisor
    }

    /**
     * Get chargeable weight (max of actual vs volumetric)
     */
    public function getChargeableWeight(int $divisor = 5000): float
    {
        return max($this->weight, $this->getVolumetricWeight($divisor));
    }

    /**
     * Calculate volume in cubic centimeters
     */
    public function getVolume(): float
    {
        return $this->length * $this->width * $this->height;
    }

    /**
     * Get volume in liters
     */
    public function getVolumeInLiters(): float
    {
        return $this->getVolume() / 1000;
    }

    /**
     * Get longest dimension
     */
    public function getLongestDimension(): float
    {
        return max($this->length, $this->width, $this->height);
    }

    /**
     * Get girth (circumference around the package)
     */
    public function getGirth(): float
    {
        // Sort dimensions to get length (longest) and width/height
        $dimensions = [$this->length, $this->width, $this->height];
        sort($dimensions);
        [$shortest, $middle, $longest] = $dimensions;

        // Girth = 2 * (width + height), where length is the longest dimension
        return 2 * ($shortest + $middle);
    }

    /**
     * Get length + girth (common shipping calculation)
     */
    public function getLengthPlusGirth(): float
    {
        return $this->getLongestDimension() + $this->getGirth();
    }

    /**
     * Validate parcel details
     */
    public function validate(): array
    {
        $errors = [];

        // Weight validation
        if ($this->weight <= 0) {
            $errors[] = 'Weight must be greater than 0';
        }
        if ($this->weight > 30) { // Most couriers have 30kg limit
            $errors[] = 'Weight exceeds maximum limit (30kg)';
        }

        // Dimension validation
        if ($this->length <= 0 || $this->width <= 0 || $this->height <= 0) {
            $errors[] = 'All dimensions must be greater than 0';
        }

        // Size limits (common courier restrictions)
        $maxDimension = 120; // 120cm is common max single dimension
        if ($this->length > $maxDimension || $this->width > $maxDimension || $this->height > $maxDimension) {
            $errors[] = "Single dimension cannot exceed {$maxDimension}cm";
        }

        // Length + girth limit (common for express couriers)
        $maxLengthPlusGirth = 300; // 300cm is common limit
        if ($this->getLengthPlusGirth() > $maxLengthPlusGirth) {
            $errors[] = "Length + girth cannot exceed {$maxLengthPlusGirth}cm";
        }

        // Declared value validation
        if ($this->declaredValue !== null && $this->declaredValue < 0) {
            $errors[] = 'Declared value cannot be negative';
        }

        // Quantity validation
        if ($this->quantity <= 0) {
            $errors[] = 'Quantity must be greater than 0';
        }

        // Hazardous material validation
        if ($this->hazardous && empty($this->hazardousType)) {
            $errors[] = 'Hazardous type must be specified for hazardous materials';
        }

        return $errors;
    }

    /**
     * Check if parcel fits in standard size categories
     */
    public function getSizeCategory(): string
    {
        $volume = $this->getVolume();
        $longestDimension = $this->getLongestDimension();

        // InPost-style size categories
        if ($longestDimension <= 8 && $this->weight <= 0.025) {
            return 'nano'; // Letters, small items
        } elseif ($longestDimension <= 19 && $this->weight <= 1) {
            return 'mini'; // Small packages
        } elseif ($longestDimension <= 24 && $this->weight <= 2) {
            return 'small'; // A5 size
        } elseif ($longestDimension <= 34 && $this->weight <= 5) {
            return 'medium'; // A4 size
        } elseif ($longestDimension <= 41 && $this->weight <= 10) {
            return 'large'; // A3 size
        } elseif ($longestDimension <= 55 && $this->weight <= 20) {
            return 'xlarge'; // Large packages
        } else {
            return 'custom'; // Requires special handling
        }
    }

    /**
     * Check if parcel requires special handling
     */
    public function requiresSpecialHandling(): bool
    {
        return $this->fragile ||
               $this->hazardous ||
               $this->weight > 20 ||
               $this->getLongestDimension() > 100 ||
               $this->getLengthPlusGirth() > 250;
    }

    /**
     * Get estimated shipping cost multiplier based on properties
     */
    public function getComplexityMultiplier(): float
    {
        $multiplier = 1.0;

        if ($this->fragile) {
            $multiplier += 0.2; // 20% surcharge for fragile
        }

        if ($this->hazardous) {
            $multiplier += 0.5; // 50% surcharge for hazardous
        }

        if ($this->getSizeCategory() === 'custom') {
            $multiplier += 0.3; // 30% surcharge for oversized
        }

        if ($this->declaredValue && $this->declaredValue > 1000) {
            $multiplier += 0.1; // 10% surcharge for high-value items
        }

        return $multiplier;
    }
}