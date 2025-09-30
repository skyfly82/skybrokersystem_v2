<?php

declare(strict_types=1);

namespace App\Courier\DTO;

use App\Courier\Enum\ShipmentStatus;

/**
 * Individual tracking event DTO
 */
readonly class TrackingEventDto
{
    public function __construct(
        public \DateTimeImmutable $timestamp,
        public ShipmentStatus $status,
        public string $description,
        public ?string $location = null,
        public ?string $courierName = null,
        public array $metadata = [],
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            timestamp: new \DateTimeImmutable($data['timestamp']),
            status: ShipmentStatus::from($data['status']),
            description: $data['description'],
            location: $data['location'] ?? null,
            courierName: $data['courier_name'] ?? null,
            metadata: $data['metadata'] ?? [],
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'timestamp' => $this->timestamp->format('c'),
            'status' => $this->status->value,
            'description' => $this->description,
            'location' => $this->location,
            'courier_name' => $this->courierName,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Get formatted timestamp
     */
    public function getFormattedTimestamp(string $format = 'd.m.Y H:i'): string
    {
        return $this->timestamp->format($format);
    }

    /**
     * Get human-readable time ago
     */
    public function getTimeAgo(): string
    {
        $now = new \DateTimeImmutable();
        $diff = $now->diff($this->timestamp);

        if ($diff->days > 0) {
            return $diff->days === 1 ? '1 dzień temu' : "{$diff->days} dni temu";
        }

        if ($diff->h > 0) {
            return $diff->h === 1 ? '1 godzinę temu' : "{$diff->h} godzin temu";
        }

        if ($diff->i > 0) {
            return $diff->i === 1 ? '1 minutę temu' : "{$diff->i} minut temu";
        }

        return 'Właśnie teraz';
    }
}