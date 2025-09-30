<?php

declare(strict_types=1);

namespace App\Courier\Event;

use App\Courier\DTO\{RateRequestDto, RateResponseDto};
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Event dispatched when courier rates are compared
 */
class CourierRateComparedEvent extends Event
{
    public const NAME = 'courier.rates.compared';

    public function __construct(
        public readonly RateRequestDto $request,
        /** @var array<RateResponseDto> */
        public readonly array $rates,
        public readonly array $errors = [],
        public readonly \DateTimeImmutable $comparedAt = new \DateTimeImmutable()
    ) {
    }

    /**
     * Get cheapest rate
     */
    public function getCheapestRate(): ?RateResponseDto
    {
        if (empty($this->rates)) {
            return null;
        }

        return min($this->rates, fn($a, $b) => $a->totalCost <=> $b->totalCost);
    }

    /**
     * Get fastest rate
     */
    public function getFastestRate(): ?RateResponseDto
    {
        if (empty($this->rates)) {
            return null;
        }

        return min($this->rates, function ($a, $b) {
            if ($a->estimatedDelivery && $b->estimatedDelivery) {
                return $a->estimatedDelivery <=> $b->estimatedDelivery;
            }
            return $a->transitDays <=> $b->transitDays;
        });
    }

    /**
     * Get number of successful rate retrievals
     */
    public function getSuccessfulRateCount(): int
    {
        return count($this->rates);
    }

    /**
     * Get number of failed courier services
     */
    public function getFailedCourierCount(): int
    {
        return count($this->errors);
    }

    /**
     * Check if comparison was successful
     */
    public function hasRates(): bool
    {
        return !empty($this->rates);
    }

    /**
     * Get comparison statistics
     */
    public function getStatistics(): array
    {
        if (empty($this->rates)) {
            return [
                'total_rates' => 0,
                'successful_couriers' => 0,
                'failed_couriers' => count($this->errors),
                'price_range' => null,
                'time_range' => null,
            ];
        }

        $costs = array_map(fn($rate) => $rate->totalCost, $this->rates);
        $times = array_map(fn($rate) => $rate->transitDays, $this->rates);

        return [
            'total_rates' => count($this->rates),
            'successful_couriers' => count(array_unique(array_map(
                fn($rate) => $rate->courierType->value,
                $this->rates
            ))),
            'failed_couriers' => count($this->errors),
            'price_range' => [
                'min' => min($costs),
                'max' => max($costs),
                'avg' => array_sum($costs) / count($costs),
            ],
            'time_range' => [
                'min' => min($times),
                'max' => max($times),
                'avg' => array_sum($times) / count($times),
            ],
        ];
    }
}