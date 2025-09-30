<?php

declare(strict_types=1);

namespace App\Domain\Courier\Contracts;

use App\Domain\Courier\DTO\LabelRequestDTO;
use App\Domain\Courier\DTO\LabelResponseDTO;
use App\Domain\Courier\Enum\LabelFormat;
use App\Domain\Courier\Exception\LabelGenerationException;

/**
 * Modern label generation interface supporting multiple formats and standards
 * Migrated from CakePHP ILabelGenerator pattern with PHP 8.4 enhancements
 */
interface ILabelGenerator
{
    /**
     * Generate shipping label in specified format
     *
     * @throws LabelGenerationException
     */
    public function generateLabel(LabelRequestDTO $request, LabelFormat $format = LabelFormat::PDF): LabelResponseDTO;

    /**
     * Generate multiple labels at once (batch processing)
     *
     * @param array<LabelRequestDTO> $requests
     * @return array<LabelResponseDTO>
     * @throws LabelGenerationException
     */
    public function generateBatchLabels(array $requests, LabelFormat $format = LabelFormat::PDF): array;

    /**
     * Get supported label formats for this courier
     *
     * @return array<LabelFormat>
     */
    public function getSupportedFormats(): array;

    /**
     * Get label dimensions and specifications
     */
    public function getLabelSpecifications(LabelFormat $format): array;

    /**
     * Validate label request before generation
     *
     * @throws LabelGenerationException
     */
    public function validateLabelRequest(LabelRequestDTO $request): bool;

    /**
     * Get label template customization options
     */
    public function getCustomizationOptions(): array;

    /**
     * Preview label before final generation
     */
    public function previewLabel(LabelRequestDTO $request, LabelFormat $format = LabelFormat::PDF): LabelResponseDTO;
}