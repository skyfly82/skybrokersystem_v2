<?php

declare(strict_types=1);

namespace App\Domain\Customer\Dashboard\DTO;

use App\Domain\Customer\Dashboard\ValueObject\PeriodFilter;
use App\Domain\Customer\Dashboard\ValueObject\ShipmentStatistics;
use App\Domain\Customer\Dashboard\ValueObject\FinancialStatistics;

final readonly class DashboardDataDTO
{
    public function __construct(
        public int $customerId,
        public PeriodFilter $period,
        public ShipmentStatistics $shipmentStats,
        public FinancialStatistics $financialStats,
        public array $recentShipments,
        public array $notifications,
        public array $upcomingDeliveries,
        public array $performanceMetrics,
        public \DateTimeImmutable $generatedAt
    ) {}

    public function toArray(): array
    {
        return [
            'customer_id' => $this->customerId,
            'period' => $this->period->toArray(),
            'shipment_statistics' => $this->shipmentStats->toArray(),
            'financial_statistics' => $this->financialStats->toArray(),
            'recent_shipments' => $this->recentShipments,
            'notifications' => $this->notifications,
            'upcoming_deliveries' => $this->upcomingDeliveries,
            'performance_metrics' => $this->performanceMetrics,
            'generated_at' => $this->generatedAt->format('c')
        ];
    }
}