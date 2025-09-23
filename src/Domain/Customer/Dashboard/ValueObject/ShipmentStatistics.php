<?php

declare(strict_types=1);

namespace App\Domain\Customer\Dashboard\ValueObject;

final readonly class ShipmentStatistics
{
    public function __construct(
        public int $totalShipments,
        public int $completedShipments,
        public int $pendingShipments,
        public int $inTransitShipments,
        public int $canceledShipments,
        public int $delayedShipments,
        public float $successRate,
        public float $averageDeliveryTime,
        public array $statusBreakdown,
        public array $courierBreakdown,
        public array $dailyTrend
    ) {}

    public function getSuccessRatePercentage(): float
    {
        return $this->totalShipments > 0
            ? round(($this->completedShipments / $this->totalShipments) * 100, 2)
            : 0.0;
    }

    public function getCompletionRate(): float
    {
        return $this->totalShipments > 0
            ? round(($this->completedShipments / $this->totalShipments) * 100, 2)
            : 0.0;
    }

    public function getCancellationRate(): float
    {
        return $this->totalShipments > 0
            ? round(($this->canceledShipments / $this->totalShipments) * 100, 2)
            : 0.0;
    }

    public function getDelayRate(): float
    {
        return $this->totalShipments > 0
            ? round(($this->delayedShipments / $this->totalShipments) * 100, 2)
            : 0.0;
    }

    public function toArray(): array
    {
        return [
            'total_shipments' => $this->totalShipments,
            'completed_shipments' => $this->completedShipments,
            'pending_shipments' => $this->pendingShipments,
            'in_transit_shipments' => $this->inTransitShipments,
            'canceled_shipments' => $this->canceledShipments,
            'delayed_shipments' => $this->delayedShipments,
            'success_rate' => $this->successRate,
            'success_rate_percentage' => $this->getSuccessRatePercentage(),
            'completion_rate' => $this->getCompletionRate(),
            'cancellation_rate' => $this->getCancellationRate(),
            'delay_rate' => $this->getDelayRate(),
            'average_delivery_time' => $this->averageDeliveryTime,
            'status_breakdown' => $this->statusBreakdown,
            'courier_breakdown' => $this->courierBreakdown,
            'daily_trend' => $this->dailyTrend
        ];
    }
}