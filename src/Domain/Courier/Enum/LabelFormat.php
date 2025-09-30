<?php

declare(strict_types=1);

namespace App\Domain\Courier\Enum;

/**
 * Supported label formats across different couriers
 * Migrated from CakePHP constants with modern PHP 8.4 enum features
 */
enum LabelFormat: string
{
    case PDF = 'pdf';
    case ZPL = 'zpl';          // Zebra Programming Language
    case EPL = 'epl';          // Eltron Programming Language
    case PNG = 'png';
    case JPG = 'jpg';
    case HTML = 'html';
    case THERMAL = 'thermal';   // Generic thermal printer format
    case PLAIN_TEXT = 'txt';    // Plain text format

    /**
     * Get file extension for the format
     */
    public function getExtension(): string
    {
        return match($this) {
            self::PDF => 'pdf',
            self::ZPL => 'zpl',
            self::EPL => 'epl',
            self::PNG => 'png',
            self::JPG => 'jpg',
            self::HTML => 'html',
            self::THERMAL => 'thermal',
            self::PLAIN_TEXT => 'txt',
        };
    }

    /**
     * Get MIME type for the format
     */
    public function getMimeType(): string
    {
        return match($this) {
            self::PDF => 'application/pdf',
            self::ZPL => 'application/x-zpl',
            self::EPL => 'application/x-epl',
            self::PNG => 'image/png',
            self::JPG => 'image/jpeg',
            self::HTML => 'text/html',
            self::THERMAL => 'application/octet-stream',
            self::PLAIN_TEXT => 'text/plain',
        };
    }

    /**
     * Check if format is binary
     */
    public function isBinary(): bool
    {
        return match($this) {
            self::PDF, self::PNG, self::JPG, self::THERMAL => true,
            self::ZPL, self::EPL, self::HTML, self::PLAIN_TEXT => false,
        };
    }

    /**
     * Check if format supports thermal printing
     */
    public function isThermalCompatible(): bool
    {
        return match($this) {
            self::ZPL, self::EPL, self::THERMAL => true,
            default => false,
        };
    }

    /**
     * Get typical label dimensions for format (in mm)
     */
    public function getTypicalDimensions(): array
    {
        return match($this) {
            self::PDF => ['width' => 100, 'height' => 150],
            self::ZPL => ['width' => 100, 'height' => 150],
            self::EPL => ['width' => 100, 'height' => 150],
            self::PNG => ['width' => 400, 'height' => 600], // pixels
            self::JPG => ['width' => 400, 'height' => 600], // pixels
            self::HTML => ['width' => 100, 'height' => 150],
            self::THERMAL => ['width' => 100, 'height' => 150],
            self::PLAIN_TEXT => ['width' => 0, 'height' => 0],
        };
    }
}