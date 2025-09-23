<?php

declare(strict_types=1);

namespace App\Domain\Customer\Dashboard\ValueObject;

final readonly class FinancialStatistics
{
    public function __construct(
        public string $totalSpent,
        public string $totalShippingCosts,
        public string $averageOrderValue,
        public string $thisMonthSpent,
        public string $lastMonthSpent,
        public string $currency,
        public array $monthlySpendingTrend,
        public array $costBreakdown,
        public float $monthlyGrowthRate
    ) {}

    public function getSpendingGrowthPercentage(): float
    {
        if ((float) $this->lastMonthSpent === 0.0) {
            return 0.0;
        }

        $thisMonth = (float) $this->thisMonthSpent;
        $lastMonth = (float) $this->lastMonthSpent;

        return round((($thisMonth - $lastMonth) / $lastMonth) * 100, 2);
    }

    public function isSpendingIncreasing(): bool
    {
        return $this->getSpendingGrowthPercentage() > 0;
    }

    public function getFormattedTotalSpent(): string
    {
        return number_format((float) $this->totalSpent, 2) . ' ' . $this->currency;
    }

    public function getFormattedAverageOrderValue(): string
    {
        return number_format((float) $this->averageOrderValue, 2) . ' ' . $this->currency;
    }

    public function toArray(): array
    {
        return [
            'total_spent' => $this->totalSpent,
            'total_shipping_costs' => $this->totalShippingCosts,
            'average_order_value' => $this->averageOrderValue,
            'this_month_spent' => $this->thisMonthSpent,
            'last_month_spent' => $this->lastMonthSpent,
            'currency' => $this->currency,
            'monthly_spending_trend' => $this->monthlySpendingTrend,
            'cost_breakdown' => $this->costBreakdown,
            'monthly_growth_rate' => $this->monthlyGrowthRate,
            'spending_growth_percentage' => $this->getSpendingGrowthPercentage(),
            'is_spending_increasing' => $this->isSpendingIncreasing(),
            'formatted_total_spent' => $this->getFormattedTotalSpent(),
            'formatted_average_order_value' => $this->getFormattedAverageOrderValue()
        ];
    }
}