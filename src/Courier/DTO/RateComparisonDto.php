<?php

declare(strict_types=1);

namespace App\Courier\DTO;

/**
 * Rate comparison result DTO
 */
readonly class RateComparisonDto
{
    public function __construct(
        public array $rates,
        public ?array $cheapest = null,
        public ?array $fastest = null,
        public ?array $recommended = null,
        public \DateTimeImmutable $comparedAt = new \DateTimeImmutable(),
        public array $metadata = []
    ) {
    }

    /**
     * Get rate for specific courier
     */
    public function getRateForCourier(string $courierType): ?array
    {
        foreach ($this->rates as $rate) {
            if ($rate['courier_type'] === $courierType) {
                return $rate;
            }
        }

        return null;
    }

    /**
     * Get rates sorted by cost (ascending)
     */
    public function getRatesSortedByCost(): array
    {
        $rates = $this->rates;
        usort($rates, fn($a, $b) => $a['total_cost'] <=> $b['total_cost']);

        return $rates;
    }

    /**
     * Get rates sorted by delivery time (fastest first)
     */
    public function getRatesSortedBySpeed(): array
    {
        $rates = $this->rates;
        usort($rates, function ($a, $b) {
            $deliveryA = new \DateTimeImmutable($a['estimated_delivery']);
            $deliveryB = new \DateTimeImmutable($b['estimated_delivery']);
            return $deliveryA <=> $deliveryB;
        });

        return $rates;
    }

    /**
     * Get total number of rates compared
     */
    public function getTotalRatesCount(): int
    {
        return count($this->rates);
    }

    /**
     * Get price range (min and max)
     */
    public function getPriceRange(): array
    {
        if (empty($this->rates)) {
            return ['min' => 0, 'max' => 0];
        }

        $costs = array_column($this->rates, 'total_cost');

        return [
            'min' => min($costs),
            'max' => max($costs),
            'average' => array_sum($costs) / count($costs)
        ];
    }

    /**
     * Get savings compared to most expensive option
     */
    public function getSavings(): ?array
    {
        if (!$this->cheapest || empty($this->rates)) {
            return null;
        }

        $costs = array_column($this->rates, 'total_cost');
        $maxCost = max($costs);
        $cheapestCost = $this->cheapest['total_cost'];

        return [
            'amount' => $maxCost - $cheapestCost,
            'percentage' => (($maxCost - $cheapestCost) / $maxCost) * 100,
            'currency' => $this->cheapest['currency']
        ];
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'rates' => $this->rates,
            'cheapest' => $this->cheapest,
            'fastest' => $this->fastest,
            'recommended' => $this->recommended,
            'compared_at' => $this->comparedAt->format('c'),
            'summary' => [
                'total_rates' => $this->getTotalRatesCount(),
                'price_range' => $this->getPriceRange(),
                'savings' => $this->getSavings()
            ],
            'metadata' => $this->metadata
        ];
    }
}