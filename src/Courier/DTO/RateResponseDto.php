<?php

declare(strict_types=1);

namespace App\Courier\DTO;

use App\Courier\Enum\CourierType;
use App\Courier\Enum\ServiceType;
use DateTimeImmutable;

/**
 * Rate calculation response DTO
 */
readonly class RateResponseDto
{
    public function __construct(
        public CourierType $courierType,
        public ServiceType $serviceType,
        public float $totalCost,
        public string $currency,
        public ?DateTimeImmutable $estimatedDelivery = null,
        public int $transitDays = 0,
        public array $breakdown = [],
        public array $surcharges = [],
        public array $taxes = [],
        public array $metadata = [],
        public ?string $serviceDescription = null,
        public ?string $quoteId = null,
        public ?DateTimeImmutable $validUntil = null,
        public bool $guaranteedDelivery = false,
        public ?float $maxLiability = null
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data, CourierType $courierType): self
    {
        return new self(
            courierType: $courierType,
            serviceType: ServiceType::from($data['service_type'] ?? ServiceType::STANDARD->value),
            totalCost: (float) ($data['total_cost'] ?? 0),
            currency: $data['currency'] ?? 'PLN',
            estimatedDelivery: isset($data['estimated_delivery'])
                ? new DateTimeImmutable($data['estimated_delivery'])
                : null,
            transitDays: (int) ($data['transit_days'] ?? 0),
            breakdown: $data['breakdown'] ?? [],
            surcharges: $data['surcharges'] ?? [],
            taxes: $data['taxes'] ?? [],
            metadata: $data['metadata'] ?? [],
            serviceDescription: $data['service_description'] ?? null,
            quoteId: $data['quote_id'] ?? null,
            validUntil: isset($data['valid_until'])
                ? new DateTimeImmutable($data['valid_until'])
                : null,
            guaranteedDelivery: (bool) ($data['guaranteed_delivery'] ?? false),
            maxLiability: isset($data['max_liability']) ? (float) $data['max_liability'] : null
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'courier_type' => $this->courierType->value,
            'service_type' => $this->serviceType->value,
            'total_cost' => $this->totalCost,
            'currency' => $this->currency,
            'estimated_delivery' => $this->estimatedDelivery?->format('Y-m-d H:i:s'),
            'transit_days' => $this->transitDays,
            'breakdown' => $this->breakdown,
            'surcharges' => $this->surcharges,
            'taxes' => $this->taxes,
            'metadata' => $this->metadata,
            'service_description' => $this->serviceDescription,
            'quote_id' => $this->quoteId,
            'valid_until' => $this->validUntil?->format('Y-m-d H:i:s'),
            'guaranteed_delivery' => $this->guaranteedDelivery,
            'max_liability' => $this->maxLiability,
        ];
    }

    /**
     * Get base shipping cost (without surcharges and taxes)
     */
    public function getBaseCost(): float
    {
        return $this->breakdown['base_cost'] ?? $this->totalCost;
    }

    /**
     * Get total surcharges amount
     */
    public function getTotalSurcharges(): float
    {
        return array_sum(array_column($this->surcharges, 'amount'));
    }

    /**
     * Get total taxes amount
     */
    public function getTotalTaxes(): float
    {
        return array_sum(array_column($this->taxes, 'amount'));
    }

    /**
     * Get net cost (without taxes)
     */
    public function getNetCost(): float
    {
        return $this->totalCost - $this->getTotalTaxes();
    }

    /**
     * Check if quote is still valid
     */
    public function isValid(): bool
    {
        if ($this->validUntil === null) {
            return true; // No expiration
        }

        return $this->validUntil > new DateTimeImmutable();
    }

    /**
     * Get days remaining for quote validity
     */
    public function getDaysRemaining(): ?int
    {
        if ($this->validUntil === null) {
            return null;
        }

        $now = new DateTimeImmutable();
        if ($this->validUntil <= $now) {
            return 0;
        }

        return (int) $now->diff($this->validUntil)->days;
    }

    /**
     * Get cost per kg
     */
    public function getCostPerKg(float $weight): float
    {
        return $weight > 0 ? $this->totalCost / $weight : 0;
    }

    /**
     * Get formatted cost string
     */
    public function getFormattedCost(int $decimals = 2): string
    {
        return number_format($this->totalCost, $decimals) . ' ' . $this->currency;
    }

    /**
     * Check if this rate is cheaper than another
     */
    public function isCheaperThan(self $other): bool
    {
        // Convert to same currency if different (simplified comparison)
        if ($this->currency !== $other->currency) {
            // In real implementation, use currency conversion service
            return false; // Cannot compare different currencies
        }

        return $this->totalCost < $other->totalCost;
    }

    /**
     * Check if this rate is faster than another
     */
    public function isFasterThan(self $other): bool
    {
        if ($this->estimatedDelivery && $other->estimatedDelivery) {
            return $this->estimatedDelivery < $other->estimatedDelivery;
        }

        return $this->transitDays < $other->transitDays;
    }

    /**
     * Get value score (considering cost and speed)
     */
    public function getValueScore(float $costWeight = 0.6, float $speedWeight = 0.4): float
    {
        // Normalize cost (lower cost = higher score)
        $costScore = 1000 / max($this->totalCost, 1);

        // Normalize speed (fewer days = higher score)
        $speedScore = 10 / max($this->transitDays, 1);

        return ($costScore * $costWeight) + ($speedScore * $speedWeight);
    }

    /**
     * Get detailed breakdown as formatted string
     */
    public function getBreakdownText(): string
    {
        $lines = [];

        if (!empty($this->breakdown)) {
            foreach ($this->breakdown as $item => $amount) {
                $lines[] = ucfirst(str_replace('_', ' ', $item)) . ': ' .
                          number_format($amount, 2) . ' ' . $this->currency;
            }
        }

        if (!empty($this->surcharges)) {
            foreach ($this->surcharges as $surcharge) {
                $lines[] = $surcharge['name'] . ': ' .
                          number_format($surcharge['amount'], 2) . ' ' . $this->currency;
            }
        }

        if (!empty($this->taxes)) {
            foreach ($this->taxes as $tax) {
                $lines[] = $tax['name'] . ': ' .
                          number_format($tax['amount'], 2) . ' ' . $this->currency;
            }
        }

        $lines[] = 'Total: ' . $this->getFormattedCost();

        return implode("\n", $lines);
    }

    /**
     * Create copy with updated fields
     */
    public function with(array $updates): self
    {
        return new self(
            courierType: isset($updates['courier_type'])
                ? CourierType::from($updates['courier_type'])
                : $this->courierType,
            serviceType: isset($updates['service_type'])
                ? ServiceType::from($updates['service_type'])
                : $this->serviceType,
            totalCost: $updates['total_cost'] ?? $this->totalCost,
            currency: $updates['currency'] ?? $this->currency,
            estimatedDelivery: isset($updates['estimated_delivery'])
                ? new DateTimeImmutable($updates['estimated_delivery'])
                : $this->estimatedDelivery,
            transitDays: $updates['transit_days'] ?? $this->transitDays,
            breakdown: $updates['breakdown'] ?? $this->breakdown,
            surcharges: $updates['surcharges'] ?? $this->surcharges,
            taxes: $updates['taxes'] ?? $this->taxes,
            metadata: $updates['metadata'] ?? $this->metadata,
            serviceDescription: $updates['service_description'] ?? $this->serviceDescription,
            quoteId: $updates['quote_id'] ?? $this->quoteId,
            validUntil: isset($updates['valid_until'])
                ? new DateTimeImmutable($updates['valid_until'])
                : $this->validUntil,
            guaranteedDelivery: $updates['guaranteed_delivery'] ?? $this->guaranteedDelivery,
            maxLiability: $updates['max_liability'] ?? $this->maxLiability
        );
    }
}