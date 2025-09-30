<?php

declare(strict_types=1);

namespace App\Courier\InPost\DTO;

/**
 * InPost dimensions DTO
 */
readonly class InPostDimensionsDTO
{
    public function __construct(
        public float $length,
        public float $width,
        public float $height,
        public string $unit = 'cm'
    ) {
    }

    public function toApiArray(): array
    {
        return [
            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,
            'unit' => $this->unit
        ];
    }
}