<?php

declare(strict_types=1);

namespace App\Domain\Customer\Dashboard\Service;

use App\Domain\Customer\Dashboard\ValueObject\PeriodFilter;
use App\Domain\Customer\Dashboard\ValueObject\ShipmentStatistics;
use App\Domain\Customer\Dashboard\ValueObject\FinancialStatistics;
use App\Repository\ShipmentRepository;
use App\Repository\OrderRepository;

class DashboardStatisticsCalculator
{
    public function __construct(
        private ShipmentRepository $shipmentRepository,
        private OrderRepository $orderRepository
    ) {}

    public function calculateShipmentStatistics(int $customerId, PeriodFilter $period): ShipmentStatistics
    {
        $shipments = $this->shipmentRepository->findByCustomerAndPeriod($customerId, $period);

        $totalShipments = count($shipments);
        $completedShipments = 0;
        $pendingShipments = 0;
        $inTransitShipments = 0;
        $canceledShipments = 0;
        $delayedShipments = 0;
        $deliveryTimes = [];
        $statusBreakdown = [];
        $courierBreakdown = [];
        $dailyTrend = [];

        foreach ($shipments as $shipment) {
            $status = $shipment->getStatus();
            $courier = $shipment->getCourierService();

            // Count by status
            match ($status) {
                'delivered' => $completedShipments++,
                'created', 'confirmed' => $pendingShipments++,
                'dispatched', 'in_transit' => $inTransitShipments++,
                'canceled' => $canceledShipments++,
                default => null
            };

            // Status breakdown
            $statusBreakdown[$status] = ($statusBreakdown[$status] ?? 0) + 1;

            // Courier breakdown
            $courierBreakdown[$courier] = ($courierBreakdown[$courier] ?? 0) + 1;

            // Calculate delivery time if completed
            if ($status === 'delivered' && $shipment->getDeliveredAt() && $shipment->getCreatedAt()) {
                $deliveryTime = $shipment->getCreatedAt()->diff($shipment->getDeliveredAt())->days;
                $deliveryTimes[] = $deliveryTime;

                // Check if delayed (more than expected delivery time)
                if ($shipment->getEstimatedDeliveryAt() &&
                    $shipment->getDeliveredAt() > $shipment->getEstimatedDeliveryAt()) {
                    $delayedShipments++;
                }
            }

            // Daily trend
            $date = $shipment->getCreatedAt()->format('Y-m-d');
            $dailyTrend[$date] = ($dailyTrend[$date] ?? 0) + 1;
        }

        $averageDeliveryTime = !empty($deliveryTimes) ? array_sum($deliveryTimes) / count($deliveryTimes) : 0;
        $successRate = $totalShipments > 0 ? ($completedShipments / $totalShipments) * 100 : 0;

        return new ShipmentStatistics(
            totalShipments: $totalShipments,
            completedShipments: $completedShipments,
            pendingShipments: $pendingShipments,
            inTransitShipments: $inTransitShipments,
            canceledShipments: $canceledShipments,
            delayedShipments: $delayedShipments,
            successRate: round($successRate, 2),
            averageDeliveryTime: round($averageDeliveryTime, 2),
            statusBreakdown: $statusBreakdown,
            courierBreakdown: $courierBreakdown,
            dailyTrend: $this->fillDailyTrend($dailyTrend, $period)
        );
    }

    public function calculateFinancialStatistics(int $customerId, PeriodFilter $period): FinancialStatistics
    {
        $orders = $this->orderRepository->findByCustomerAndPeriod($customerId, $period);

        $totalSpent = 0;
        $totalShippingCosts = 0;
        $orderValues = [];
        $monthlySpending = [];
        $costBreakdown = [
            'shipping' => 0,
            'products' => 0,
            'insurance' => 0,
            'cod' => 0
        ];

        foreach ($orders as $order) {
            $orderTotal = (float) $order->getTotalAmount();
            $shippingCost = (float) ($order->getShippingCost() ?? 0);

            $totalSpent += $orderTotal;
            $totalShippingCosts += $shippingCost;
            $orderValues[] = $orderTotal;

            // Monthly breakdown
            $month = $order->getCreatedAt()->format('Y-m');
            $monthlySpending[$month] = ($monthlySpending[$month] ?? 0) + $orderTotal;

            // Cost breakdown
            $costBreakdown['shipping'] += $shippingCost;
            $costBreakdown['products'] += $orderTotal - $shippingCost;

            foreach ($order->getShipments() as $shipment) {
                if ($shipment->getInsuranceAmount()) {
                    $costBreakdown['insurance'] += (float) $shipment->getInsuranceAmount();
                }
                if ($shipment->getCodAmount()) {
                    $costBreakdown['cod'] += (float) $shipment->getCodAmount();
                }
            }
        }

        $averageOrderValue = !empty($orderValues) ? array_sum($orderValues) / count($orderValues) : 0;

        // Calculate this month and last month spending
        $thisMonth = (new \DateTimeImmutable())->format('Y-m');
        $lastMonth = (new \DateTimeImmutable())->modify('-1 month')->format('Y-m');

        $thisMonthSpent = $monthlySpending[$thisMonth] ?? 0;
        $lastMonthSpent = $monthlySpending[$lastMonth] ?? 0;

        $monthlyGrowthRate = $lastMonthSpent > 0
            ? (($thisMonthSpent - $lastMonthSpent) / $lastMonthSpent) * 100
            : 0;

        return new FinancialStatistics(
            totalSpent: number_format($totalSpent, 2, '.', ''),
            totalShippingCosts: number_format($totalShippingCosts, 2, '.', ''),
            averageOrderValue: number_format($averageOrderValue, 2, '.', ''),
            thisMonthSpent: number_format($thisMonthSpent, 2, '.', ''),
            lastMonthSpent: number_format($lastMonthSpent, 2, '.', ''),
            currency: 'PLN',
            monthlySpendingTrend: $monthlySpending,
            costBreakdown: $costBreakdown,
            monthlyGrowthRate: round($monthlyGrowthRate, 2)
        );
    }

    private function fillDailyTrend(array $dailyTrend, PeriodFilter $period): array
    {
        $filled = [];
        $current = $period->startDate;

        while ($current <= $period->endDate) {
            $dateKey = $current->format('Y-m-d');
            $filled[$dateKey] = $dailyTrend[$dateKey] ?? 0;
            $current = $current->modify('+1 day');
        }

        return $filled;
    }
}