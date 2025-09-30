<?php

declare(strict_types=1);

namespace App\Courier\DTO;

/**
 * Shipping label DTO
 */
readonly class LabelDto
{
    public function __construct(
        public string $content,
        public string $format,
        public string $filename,
        public string $mimeType,
        public int $size,
        public ?\DateTimeImmutable $expiresAt = null,
        public ?string $url = null,
        public array $metadata = [],
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            content: $data['content'],
            format: $data['format'],
            filename: $data['filename'],
            mimeType: $data['mime_type'],
            size: (int) $data['size'],
            expiresAt: isset($data['expires_at'])
                ? new \DateTimeImmutable($data['expires_at'])
                : null,
            url: $data['url'] ?? null,
            metadata: $data['metadata'] ?? [],
        );
    }

    /**
     * Create PDF label
     */
    public static function createPdf(
        string $content,
        string $filename,
        ?\DateTimeImmutable $expiresAt = null,
        ?string $url = null
    ): self {
        return new self(
            content: $content,
            format: 'pdf',
            filename: $filename,
            mimeType: 'application/pdf',
            size: strlen($content),
            expiresAt: $expiresAt,
            url: $url,
        );
    }

    /**
     * Create ZPL label
     */
    public static function createZpl(
        string $content,
        string $filename,
        ?\DateTimeImmutable $expiresAt = null,
        ?string $url = null
    ): self {
        return new self(
            content: $content,
            format: 'zpl',
            filename: $filename,
            mimeType: 'application/octet-stream',
            size: strlen($content),
            expiresAt: $expiresAt,
            url: $url,
        );
    }

    /**
     * Create PNG label
     */
    public static function createPng(
        string $content,
        string $filename,
        ?\DateTimeImmutable $expiresAt = null,
        ?string $url = null
    ): self {
        return new self(
            content: $content,
            format: 'png',
            filename: $filename,
            mimeType: 'image/png',
            size: strlen($content),
            expiresAt: $expiresAt,
            url: $url,
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'format' => $this->format,
            'filename' => $this->filename,
            'mime_type' => $this->mimeType,
            'size' => $this->size,
            'expires_at' => $this->expiresAt?->format('c'),
            'url' => $this->url,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Check if label is expired
     */
    public function isExpired(): bool
    {
        if ($this->expiresAt === null) {
            return false;
        }

        return new \DateTimeImmutable() > $this->expiresAt;
    }

    /**
     * Get content as base64
     */
    public function getBase64Content(): string
    {
        return base64_encode($this->content);
    }

    /**
     * Get formatted file size
     */
    public function getFormattedSize(): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->size;
        $unitIndex = 0;

        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }

        return round($size, 2) . ' ' . $units[$unitIndex];
    }

    /**
     * Get download headers for HTTP response
     */
    public function getDownloadHeaders(): array
    {
        return [
            'Content-Type' => $this->mimeType,
            'Content-Disposition' => sprintf('attachment; filename="%s"', $this->filename),
            'Content-Length' => (string) $this->size,
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];
    }

    /**
     * Save label to file
     */
    public function saveToFile(string $path): bool
    {
        return file_put_contents($path, $this->content) !== false;
    }
}