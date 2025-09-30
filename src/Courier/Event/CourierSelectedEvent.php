<?php

declare(strict_types=1);

namespace App\Courier\Event;

use App\Courier\DTO\RateResponseDto;
use App\Courier\Enum\CourierType;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Event dispatched when a courier is selected for shipment
 */
class CourierSelectedEvent extends Event
{
    public const NAME = 'courier.selected';

    public function __construct(
        public readonly CourierType $courierType,
        public readonly string $selectionCriteria,
        public readonly RateResponseDto $selectedRate,
        public readonly array $metadata = [],
        public readonly \DateTimeImmutable $selectedAt = new \DateTimeImmutable()
    ) {
    }

    /**
     * Get courier display name
     */
    public function getCourierDisplayName(): string
    {
        return $this->courierType->getDisplayName();
    }

    /**
     * Get selection reason
     */
    public function getSelectionReason(): string
    {
        return match ($this->selectionCriteria) {
            'cheapest' => sprintf(
                'Selected as cheapest option at %s %s',
                number_format($this->selectedRate->totalCost, 2),
                $this->selectedRate->currency
            ),
            'fastest' => sprintf(
                'Selected as fastest option with %d transit days',
                $this->selectedRate->transitDays
            ),
            'best_value' => 'Selected as best value option (cost vs speed)',
            default => 'Selected based on custom criteria: ' . $this->selectionCriteria,
        };
    }

    /**
     * Get selection summary for logging
     */
    public function getSelectionSummary(): array
    {
        return [
            'courier' => $this->courierType->value,
            'courier_name' => $this->getCourierDisplayName(),
            'criteria' => $this->selectionCriteria,
            'cost' => $this->selectedRate->totalCost,
            'currency' => $this->selectedRate->currency,
            'transit_days' => $this->selectedRate->transitDays,
            'service_type' => $this->selectedRate->serviceType->value,
            'reason' => $this->getSelectionReason(),
            'selected_at' => $this->selectedAt->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Check if selection was cost-based
     */
    public function isCostBased(): bool
    {
        return in_array($this->selectionCriteria, ['cheapest', 'best_value'], true);
    }

    /**
     * Check if selection was speed-based
     */
    public function isSpeedBased(): bool
    {
        return in_array($this->selectionCriteria, ['fastest', 'best_value'], true);
    }
}