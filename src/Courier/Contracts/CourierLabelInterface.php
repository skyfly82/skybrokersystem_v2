<?php

declare(strict_types=1);

namespace App\Courier\Contracts;

use App\Courier\DTO\LabelDto;
use App\Courier\Enum\LabelFormat;
use App\Courier\Exception\CourierException;

/**
 * Interface for courier label generation
 */
interface CourierLabelInterface
{
    /**
     * Generate shipping label
     *
     * @param string $shipmentId Shipment identifier
     * @param LabelFormat $format Label format (PDF, ZPL, etc.)
     * @return LabelDto Generated label data
     * @throws CourierException When label generation fails
     */
    public function generateLabel(string $shipmentId, LabelFormat $format = LabelFormat::PDF): LabelDto;

    /**
     * Generate multiple labels in batch
     *
     * @param array<string> $shipmentIds Multiple shipment identifiers
     * @param LabelFormat $format Label format
     * @return array<string, LabelDto> Labels keyed by shipment ID
     * @throws CourierException When label generation fails
     */
    public function generateMultipleLabels(array $shipmentIds, LabelFormat $format = LabelFormat::PDF): array;

    /**
     * Generate return label
     *
     * @param string $shipmentId Original shipment identifier
     * @param LabelFormat $format Label format
     * @return LabelDto Generated return label
     * @throws CourierException When return label generation fails
     */
    public function generateReturnLabel(string $shipmentId, LabelFormat $format = LabelFormat::PDF): LabelDto;

    /**
     * Get supported label formats
     *
     * @return array<LabelFormat> Supported label formats
     */
    public function getSupportedLabelFormats(): array;

    /**
     * Validate if label can be generated for shipment
     *
     * @param string $shipmentId Shipment identifier
     * @return bool True if label can be generated
     * @throws CourierException When validation fails
     */
    public function canGenerateLabel(string $shipmentId): bool;

    /**
     * Get label dimensions for format
     *
     * @param LabelFormat $format Label format
     * @return array{width: float, height: float, unit: string} Label dimensions
     */
    public function getLabelDimensions(LabelFormat $format): array;
}