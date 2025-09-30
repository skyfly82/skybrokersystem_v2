<?php

declare(strict_types=1);

namespace App\Courier\DTO;

/**
 * Opening hours DTO for pickup points
 */
readonly class OpeningHourDto
{
    public function __construct(
        public int $dayOfWeek, // 0 = Sunday, 6 = Saturday
        public string $openTime, // HH:MM format
        public string $closeTime, // HH:MM format
        public bool $isOpen = true,
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            dayOfWeek: (int) $data['day_of_week'],
            openTime: $data['open_time'],
            closeTime: $data['close_time'],
            isOpen: $data['is_open'] ?? true,
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'day_of_week' => $this->dayOfWeek,
            'open_time' => $this->openTime,
            'close_time' => $this->closeTime,
            'is_open' => $this->isOpen,
        ];
    }

    /**
     * Get day name in Polish
     */
    public function getDayName(): string
    {
        return match ($this->dayOfWeek) {
            0 => 'Niedziela',
            1 => 'Poniedziałek',
            2 => 'Wtorek',
            3 => 'Środa',
            4 => 'Czwartek',
            5 => 'Piątek',
            6 => 'Sobota',
        };
    }

    /**
     * Get formatted hours string
     */
    public function getFormattedHours(): string
    {
        if (!$this->isOpen) {
            return 'Zamknięte';
        }

        return sprintf('%s - %s', $this->openTime, $this->closeTime);
    }

    /**
     * Check if currently within opening hours
     */
    public function isCurrentlyOpen(): bool
    {
        if (!$this->isOpen) {
            return false;
        }

        $now = new \DateTimeImmutable();
        $currentDayOfWeek = (int) $now->format('w');

        if ($currentDayOfWeek !== $this->dayOfWeek) {
            return false;
        }

        $currentTime = $now->format('H:i');

        return $currentTime >= $this->openTime && $currentTime <= $this->closeTime;
    }
}