<?php

declare(strict_types=1);

namespace App\Courier\Enum;

/**
 * Supported shipping label formats
 */
enum LabelFormat: string
{
    case PDF = 'pdf';
    case ZPL = 'zpl';
    case EPL = 'epl';
    case ZEBRA = 'zebra';
    case PNG = 'png';
    case JPEG = 'jpeg';
    case HTML = 'html';

    /**
     * Get display name
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::PDF => 'PDF Document',
            self::ZPL => 'ZPL (Zebra)',
            self::EPL => 'EPL (Eltron)',
            self::ZEBRA => 'Zebra Native',
            self::PNG => 'PNG Image',
            self::JPEG => 'JPEG Image',
            self::HTML => 'HTML Document',
        };
    }

    /**
     * Get MIME type
     */
    public function getMimeType(): string
    {
        return match ($this) {
            self::PDF => 'application/pdf',
            self::ZPL => 'text/plain',
            self::EPL => 'text/plain',
            self::ZEBRA => 'text/plain',
            self::PNG => 'image/png',
            self::JPEG => 'image/jpeg',
            self::HTML => 'text/html',
        };
    }

    /**
     * Get file extension
     */
    public function getFileExtension(): string
    {
        return match ($this) {
            self::PDF => 'pdf',
            self::ZPL => 'zpl',
            self::EPL => 'epl',
            self::ZEBRA => 'txt',
            self::PNG => 'png',
            self::JPEG => 'jpg',
            self::HTML => 'html',
        };
    }

    /**
     * Check if format is for thermal printers
     */
    public function isThermalFormat(): bool
    {
        return match ($this) {
            self::ZPL, self::EPL, self::ZEBRA => true,
            default => false,
        };
    }

    /**
     * Check if format is printable on standard printers
     */
    public function isStandardPrintable(): bool
    {
        return match ($this) {
            self::PDF, self::PNG, self::JPEG, self::HTML => true,
            default => false,
        };
    }

    /**
     * Get typical DPI for the format
     */
    public function getTypicalDpi(): int
    {
        return match ($this) {
            self::PDF => 300,
            self::ZPL, self::EPL, self::ZEBRA => 203, // Thermal printer standard
            self::PNG, self::JPEG => 300,
            self::HTML => 96, // Screen DPI
        };
    }

    /**
     * Check if format supports color
     */
    public function supportsColor(): bool
    {
        return match ($this) {
            self::PDF, self::PNG, self::JPEG, self::HTML => true,
            default => false,
        };
    }
}