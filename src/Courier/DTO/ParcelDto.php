<?php

declare(strict_types=1);

namespace App\Courier\DTO;

use App\Courier\Enum\ServiceType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Parcel/package data transfer object
 */
readonly class ParcelDto
{
    public function __construct(
        #[Assert\Positive]
        #[Assert\Range(min: 0.01, max: 1000)]
        public float $weight,

        #[Assert\Positive]
        #[Assert\Range(min: 0.1, max: 300)]
        public float $length,

        #[Assert\Positive]
        #[Assert\Range(min: 0.1, max: 300)]
        public float $width,

        #[Assert\Positive]
        #[Assert\Range(min: 0.1, max: 300)]
        public float $height,

        #[Assert\Length(max: 500)]
        public ?string $description = null,

        #[Assert\Length(max: 50)]
        public ?string $reference = null,

        #[Assert\PositiveOrZero]
        public ?float $declaredValue = null,

        #[Assert\PositiveOrZero]
        public ?float $insuranceValue = null,

        #[Assert\Currency]
        public string $currency = 'PLN',

        public array $contents = [],
        public array $customsData = [],
        public array $metadata = []
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            weight: (float) ($data['weight'] ?? 0),
            length: (float) ($data['length'] ?? 0),
            width: (float) ($data['width'] ?? 0),
            height: (float) ($data['height'] ?? 0),
            description: $data['description'] ?? null,
            reference: $data['reference'] ?? null,
            declaredValue: isset($data['declared_value']) ? (float) $data['declared_value'] : null,
            insuranceValue: isset($data['insurance_value']) ? (float) $data['insurance_value'] : null,
            currency: $data['currency'] ?? 'PLN',
            contents: $data['contents'] ?? [],
            customsData: $data['customs_data'] ?? [],
            metadata: $data['metadata'] ?? []
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'weight' => $this->weight,
            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,
            'description' => $this->description,
            'reference' => $this->reference,
            'declared_value' => $this->declaredValue,
            'insurance_value' => $this->insuranceValue,
            'currency' => $this->currency,
            'contents' => $this->contents,
            'customs_data' => $this->customsData,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Calculate volume in cubic centimeters
     */
    public function getVolume(): float
    {
        return $this->length * $this->width * $this->height;
    }

    /**
     * Calculate volumetric weight (standard divisor: 5000)
     */
    public function getVolumetricWeight(int $divisor = 5000): float
    {
        return $this->getVolume() / $divisor;
    }

    /**
     * Get billable weight (higher of actual or volumetric weight)
     */
    public function getBillableWeight(int $volumetricDivisor = 5000): float
    {
        return max($this->weight, $this->getVolumetricWeight($volumetricDivisor));
    }

    /**
     * Get girth (perimeter around the thickest part)
     */
    public function getGirth(): float
    {
        $dimensions = [$this->length, $this->width, $this->height];
        sort($dimensions);

        // Girth = 2 × (width + height) where length is the longest dimension
        return 2 * ($dimensions[0] + $dimensions[1]);
    }

    /**
     * Get length plus girth (L + G)
     */
    public function getLengthPlusGirth(): float
    {
        $dimensions = [$this->length, $this->width, $this->height];
        sort($dimensions, SORT_NUMERIC);

        $longestSide = end($dimensions);

        return $longestSide + $this->getGirth();
    }

    /**
     * Check if parcel fits InPost locker size limits
     */
    public function fitsInPostLocker(): bool
    {
        // InPost A size: 8×38×64cm, max 25kg
        // InPost B size: 19×38×64cm, max 25kg
        // InPost C size: 41×38×64cm, max 25kg

        if ($this->weight > 25) {
            return false;
        }

        $dimensions = [$this->length, $this->width, $this->height];
        sort($dimensions);

        // Check if it fits in largest locker (C)
        return $dimensions[0] <= 38 && $dimensions[1] <= 41 && $dimensions[2] <= 64;
    }

    /**
     * Get InPost parcel size category
     */
    public function getInPostSize(): ?string
    {
        if (!$this->fitsInPostLocker()) {
            return null;
        }

        $dimensions = [$this->length, $this->width, $this->height];
        sort($dimensions);

        if ($dimensions[0] <= 8 && $dimensions[1] <= 38 && $dimensions[2] <= 64) {
            return 'A';
        } elseif ($dimensions[0] <= 19 && $dimensions[1] <= 38 && $dimensions[2] <= 64) {
            return 'B';
        } elseif ($dimensions[0] <= 38 && $dimensions[1] <= 41 && $dimensions[2] <= 64) {
            return 'C';
        }

        return null;
    }

    /**
     * Check if parcel requires special handling
     */
    public function requiresSpecialHandling(): bool
    {
        // Heavy parcels
        if ($this->weight > 50) {
            return true;
        }

        // Large parcels
        if (max($this->length, $this->width, $this->height) > 150) {
            return true;
        }

        // High value parcels
        if (($this->declaredValue ?? 0) > 10000) {
            return true;
        }

        // Irregular shape (one dimension much larger than others)
        $dimensions = [$this->length, $this->width, $this->height];
        $maxDim = max($dimensions);
        $minDim = min($dimensions);

        return ($maxDim / $minDim) > 10;
    }

    /**
     * Check if international customs declaration is required
     */
    public function requiresCustomsDeclaration(): bool
    {
        return !empty($this->customsData) || ($this->declaredValue ?? 0) > 0;
    }

    /**
     * Get estimated shipping cost multiplier based on dimensions and weight
     */
    public function getShippingComplexity(): float
    {
        $complexity = 1.0;

        // Weight factor
        if ($this->weight > 10) {
            $complexity += 0.2;
        }
        if ($this->weight > 30) {
            $complexity += 0.3;
        }

        // Size factor
        $volume = $this->getVolume();
        if ($volume > 100000) { // > 100L
            $complexity += 0.2;
        }
        if ($volume > 500000) { // > 500L
            $complexity += 0.5;
        }

        // Special handling
        if ($this->requiresSpecialHandling()) {
            $complexity += 0.4;
        }

        // High value
        if (($this->declaredValue ?? 0) > 5000) {
            $complexity += 0.3;
        }

        return $complexity;
    }

    /**
     * Create copy with updated fields
     */
    public function with(array $updates): self
    {
        return new self(
            weight: $updates['weight'] ?? $this->weight,
            length: $updates['length'] ?? $this->length,
            width: $updates['width'] ?? $this->width,
            height: $updates['height'] ?? $this->height,
            description: $updates['description'] ?? $this->description,
            reference: $updates['reference'] ?? $this->reference,
            declaredValue: $updates['declared_value'] ?? $this->declaredValue,
            insuranceValue: $updates['insurance_value'] ?? $this->insuranceValue,
            currency: $updates['currency'] ?? $this->currency,
            contents: $updates['contents'] ?? $this->contents,
            customsData: $updates['customs_data'] ?? $this->customsData,
            metadata: $updates['metadata'] ?? $this->metadata
        );
    }
}