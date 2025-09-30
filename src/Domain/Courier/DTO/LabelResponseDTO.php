<?php

declare(strict_types=1);

namespace App\Domain\Courier\DTO;

use App\Domain\Courier\Enum\LabelFormat;

/**
 * Label generation response DTO with binary data and metadata
 * Migrated from CakePHP array structures to type-safe DTO
 */
readonly class LabelResponseDTO
{
    public function __construct(
        public string $trackingNumber,
        public string $shipmentId,
        public LabelFormat $format,
        public string $labelData, // Base64 encoded binary data or raw text
        public string $fileName,
        public int $fileSize,
        public string $mimeType,
        public array $metadata = [],
        public ?\DateTimeInterface $generatedAt = null,
        public ?string $barcode = null,
        public ?string $qrCode = null,
        public ?array $dimensions = null, // ['width' => int, 'height' => int]
    ) {}

    /**
     * Create from API response
     */
    public static function fromApiResponse(array $response, LabelFormat $format): self
    {
        return new self(
            trackingNumber: $response['tracking_number'],
            shipmentId: $response['shipment_id'],
            format: $format,
            labelData: $response['label_data'],
            fileName: $response['file_name'] ?? self::generateFileName($response['tracking_number'], $format),
            fileSize: $response['file_size'] ?? strlen(base64_decode($response['label_data'] ?? '')),
            mimeType: $response['mime_type'] ?? $format->getMimeType(),
            metadata: $response['metadata'] ?? [],
            generatedAt: isset($response['generated_at'])
                ? new \DateTimeImmutable($response['generated_at'])
                : new \DateTimeImmutable(),
            barcode: $response['barcode'] ?? null,
            qrCode: $response['qr_code'] ?? null,
            dimensions: $response['dimensions'] ?? $format->getTypicalDimensions(),
        );
    }

    /**
     * Generate standardized filename
     */
    private static function generateFileName(string $trackingNumber, LabelFormat $format): string
    {
        $timestamp = date('YmdHis');
        return "label_{$trackingNumber}_{$timestamp}.{$format->getExtension()}";
    }

    /**
     * Get decoded binary data
     */
    public function getBinaryData(): string
    {
        if ($this->format->isBinary()) {
            return base64_decode($this->labelData);
        }

        return $this->labelData;
    }

    /**
     * Save label to file
     */
    public function saveToFile(string $directory): string
    {
        $filePath = rtrim($directory, '/') . '/' . $this->fileName;

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($filePath, $this->getBinaryData());

        return $filePath;
    }

    /**
     * Get data URL for direct browser display
     */
    public function getDataUrl(): string
    {
        $data = $this->format->isBinary() ? $this->labelData : base64_encode($this->labelData);
        return "data:{$this->mimeType};base64,{$data}";
    }

    /**
     * Convert to array for API responses
     */
    public function toArray(): array
    {
        return [
            'tracking_number' => $this->trackingNumber,
            'shipment_id' => $this->shipmentId,
            'format' => $this->format->value,
            'label_data' => $this->labelData,
            'file_name' => $this->fileName,
            'file_size' => $this->fileSize,
            'mime_type' => $this->mimeType,
            'metadata' => $this->metadata,
            'generated_at' => $this->generatedAt?->format('c'),
            'barcode' => $this->barcode,
            'qr_code' => $this->qrCode,
            'dimensions' => $this->dimensions,
        ];
    }

    /**
     * Validate label data integrity
     */
    public function validateIntegrity(): bool
    {
        // Check if label data is valid base64 for binary formats
        if ($this->format->isBinary()) {
            $decoded = base64_decode($this->labelData, true);
            if ($decoded === false) {
                return false;
            }

            // Verify file size matches
            if (strlen($decoded) !== $this->fileSize) {
                return false;
            }
        }

        // Check required fields
        if (empty($this->trackingNumber) || empty($this->shipmentId) || empty($this->labelData)) {
            return false;
        }

        return true;
    }

    /**
     * Get printable instructions for the format
     */
    public function getPrintingInstructions(): array
    {
        return match($this->format) {
            LabelFormat::PDF => [
                'printer_type' => 'Standard printer',
                'paper_size' => 'A4 or label roll',
                'settings' => 'Actual size, no scaling',
            ],
            LabelFormat::ZPL => [
                'printer_type' => 'Zebra thermal printer',
                'paper_size' => 'Direct thermal labels',
                'settings' => 'Send ZPL commands directly to printer',
            ],
            LabelFormat::EPL => [
                'printer_type' => 'Eltron thermal printer',
                'paper_size' => 'Direct thermal labels',
                'settings' => 'Send EPL commands directly to printer',
            ],
            LabelFormat::THERMAL => [
                'printer_type' => 'Generic thermal printer',
                'paper_size' => 'Thermal labels',
                'settings' => 'Printer-specific format',
            ],
            default => [
                'printer_type' => 'Standard printer',
                'paper_size' => 'A4 paper',
                'settings' => 'Default print settings',
            ],
        };
    }
}