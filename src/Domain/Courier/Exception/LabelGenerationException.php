<?php

declare(strict_types=1);

namespace App\Domain\Courier\Exception;

/**
 * Exception thrown when label generation fails
 * Migrated from CakePHP exception patterns with modern error handling
 */
class LabelGenerationException extends CourierIntegrationException
{
    public const CODE_INVALID_FORMAT = 1001;
    public const CODE_INVALID_SHIPMENT_ID = 1002;
    public const CODE_LABEL_NOT_FOUND = 1003;
    public const CODE_TEMPLATE_ERROR = 1004;
    public const CODE_PRINTER_COMMUNICATION_ERROR = 1005;
    public const CODE_LABEL_SIZE_ERROR = 1006;
    public const CODE_BARCODE_GENERATION_ERROR = 1007;
    public const CODE_QR_CODE_GENERATION_ERROR = 1008;
    public const CODE_LABEL_DATA_CORRUPTION = 1009;
    public const CODE_UNSUPPORTED_FORMAT = 1010;

    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        private ?string $trackingNumber = null,
        private ?string $shipmentId = null,
        private ?string $labelFormat = null,
        private ?array $context = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Create exception for invalid format
     */
    public static function invalidFormat(string $format, ?string $trackingNumber = null): self
    {
        return new self(
            message: "Invalid label format: {$format}",
            code: self::CODE_INVALID_FORMAT,
            trackingNumber: $trackingNumber,
            labelFormat: $format,
            context: ['format' => $format]
        );
    }

    /**
     * Create exception for invalid shipment ID
     */
    public static function invalidShipmentId(string $shipmentId): self
    {
        return new self(
            message: "Invalid shipment ID: {$shipmentId}",
            code: self::CODE_INVALID_SHIPMENT_ID,
            shipmentId: $shipmentId,
            context: ['shipment_id' => $shipmentId]
        );
    }

    /**
     * Create exception for label not found
     */
    public static function labelNotFound(string $trackingNumber): self
    {
        return new self(
            message: "Label not found for tracking number: {$trackingNumber}",
            code: self::CODE_LABEL_NOT_FOUND,
            trackingNumber: $trackingNumber,
            context: ['tracking_number' => $trackingNumber]
        );
    }

    /**
     * Create exception for template error
     */
    public static function templateError(string $templateName, string $error): self
    {
        return new self(
            message: "Label template error in '{$templateName}': {$error}",
            code: self::CODE_TEMPLATE_ERROR,
            context: [
                'template_name' => $templateName,
                'template_error' => $error
            ]
        );
    }

    /**
     * Create exception for printer communication error
     */
    public static function printerCommunicationError(string $printerType, string $error): self
    {
        return new self(
            message: "Printer communication error ({$printerType}): {$error}",
            code: self::CODE_PRINTER_COMMUNICATION_ERROR,
            context: [
                'printer_type' => $printerType,
                'communication_error' => $error
            ]
        );
    }

    /**
     * Create exception for label size error
     */
    public static function labelSizeError(array $dimensions, array $maxDimensions): self
    {
        return new self(
            message: "Label size error: dimensions exceed maximum allowed",
            code: self::CODE_LABEL_SIZE_ERROR,
            context: [
                'dimensions' => $dimensions,
                'max_dimensions' => $maxDimensions
            ]
        );
    }

    /**
     * Create exception for barcode generation error
     */
    public static function barcodeGenerationError(string $data, string $error): self
    {
        return new self(
            message: "Barcode generation error: {$error}",
            code: self::CODE_BARCODE_GENERATION_ERROR,
            context: [
                'barcode_data' => $data,
                'generation_error' => $error
            ]
        );
    }

    /**
     * Create exception for unsupported format
     */
    public static function unsupportedFormat(string $format, array $supportedFormats): self
    {
        return new self(
            message: "Unsupported label format '{$format}'. Supported formats: " . implode(', ', $supportedFormats),
            code: self::CODE_UNSUPPORTED_FORMAT,
            labelFormat: $format,
            context: [
                'requested_format' => $format,
                'supported_formats' => $supportedFormats
            ]
        );
    }

    /**
     * Get tracking number
     */
    public function getTrackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    /**
     * Get shipment ID
     */
    public function getShipmentId(): ?string
    {
        return $this->shipmentId;
    }

    /**
     * Get label format
     */
    public function getLabelFormat(): ?string
    {
        return $this->labelFormat;
    }

    /**
     * Get additional context
     */
    public function getContext(): ?array
    {
        return $this->context;
    }

    /**
     * Get error details for logging
     */
    public function getErrorDetails(): array
    {
        return [
            'exception_type' => 'LabelGenerationException',
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
            'tracking_number' => $this->trackingNumber,
            'shipment_id' => $this->shipmentId,
            'label_format' => $this->labelFormat,
            'context' => $this->context,
            'file' => $this->getFile(),
            'line' => $this->getLine(),
            'trace' => $this->getTraceAsString(),
        ];
    }

    /**
     * Check if error is recoverable
     */
    public function isRecoverable(): bool
    {
        return match($this->getCode()) {
            self::CODE_PRINTER_COMMUNICATION_ERROR => true,
            self::CODE_TEMPLATE_ERROR => true,
            self::CODE_LABEL_DATA_CORRUPTION => true,
            default => false,
        };
    }

    /**
     * Get suggested action for the error
     */
    public function getSuggestedAction(): string
    {
        return match($this->getCode()) {
            self::CODE_INVALID_FORMAT => 'Use a supported label format',
            self::CODE_INVALID_SHIPMENT_ID => 'Verify the shipment ID is correct',
            self::CODE_LABEL_NOT_FOUND => 'Ensure the shipment exists and label was created',
            self::CODE_TEMPLATE_ERROR => 'Check label template configuration',
            self::CODE_PRINTER_COMMUNICATION_ERROR => 'Check printer connection and retry',
            self::CODE_LABEL_SIZE_ERROR => 'Adjust label dimensions to fit within limits',
            self::CODE_BARCODE_GENERATION_ERROR => 'Verify barcode data format',
            self::CODE_QR_CODE_GENERATION_ERROR => 'Verify QR code data format',
            self::CODE_LABEL_DATA_CORRUPTION => 'Regenerate the label',
            self::CODE_UNSUPPORTED_FORMAT => 'Choose a supported format',
            default => 'Contact support for assistance',
        };
    }
}