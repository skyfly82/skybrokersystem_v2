<?php

declare(strict_types=1);

namespace App\Service\Customer;

use App\Entity\CustomerUser;
use App\Repository\ShipmentRepository;
use App\Repository\OrderRepository;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Customer Dashboard Service
 * Provides data and statistics for customer dashboard
 */
class DashboardService
{
    public function __construct(
        private ShipmentRepository $shipmentRepository,
        private OrderRepository $orderRepository
    ) {}

    /**
     * Get dashboard statistics for customer
     */
    public function getDashboardStats(CustomerUser $customer): array
    {
        $customerId = $customer->getCustomer()->getId();

        return [
            'totalShipments' => $this->getTotalShipments($customerId),
            'activeShipments' => $this->getActiveShipments($customerId),
            'monthlyCost' => $this->getMonthlyCost($customerId),
            'deliveredShipments' => $this->getDeliveredShipments($customerId),
            'monthlyGrowth' => $this->getMonthlyGrowth($customerId),
            'accountBalance' => $this->getAccountBalance($customerId),
            'successRate' => $this->getSuccessRate($customerId)
        ];
    }

    /**
     * Get recent shipments for customer
     */
    public function getRecentShipments(CustomerUser $customer, int $limit = 5): array
    {
        return $this->shipmentRepository->findRecentForCustomer(
            $customer->getCustomer()->getId(),
            $limit
        );
    }

    /**
     * Get monthly activity data for charts
     */
    public function getMonthlyActivity(CustomerUser $customer): array
    {
        $customerId = $customer->getCustomer()->getId();

        // Get last 6 months data
        $months = [];
        $data = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = new \DateTime("-{$i} months");
            $months[] = $date->format('M');

            // Count shipments for this month
            $count = $this->shipmentRepository->countForCustomerInMonth(
                $customerId,
                $date->format('Y'),
                $date->format('n')
            );
            $data[] = $count;
        }

        return [
            'labels' => $months,
            'data' => $data
        ];
    }

    /**
     * Get status distribution data for charts
     */
    public function getStatusDistribution(CustomerUser $customer): array
    {
        $customerId = $customer->getCustomer()->getId();

        return [
            'labels' => ['Dostarczone', 'W transporcie', 'Przygotowanie', 'Anulowane'],
            'data' => [
                $this->shipmentRepository->countByStatusForCustomer($customerId, 'delivered'),
                $this->shipmentRepository->countByStatusForCustomer($customerId, 'in_transit'),
                $this->shipmentRepository->countByStatusForCustomer($customerId, 'preparing'),
                $this->shipmentRepository->countByStatusForCustomer($customerId, 'cancelled')
            ]
        ];
    }

    private function getTotalShipments(int $customerId): int
    {
        return $this->shipmentRepository->countAllForCustomer($customerId);
    }

    private function getActiveShipments(int $customerId): int
    {
        return $this->shipmentRepository->countActiveForCustomer($customerId);
    }

    private function getMonthlyCost(int $customerId): float
    {
        $currentMonth = new \DateTime('first day of this month');
        return $this->orderRepository->getTotalCostForCustomerSince($customerId, $currentMonth) ?? 0.0;
    }

    private function getDeliveredShipments(int $customerId): int
    {
        return $this->shipmentRepository->countByStatusForCustomer($customerId, 'delivered');
    }

    private function getMonthlyGrowth(int $customerId): float
    {
        $thisMonth = $this->shipmentRepository->countForCustomerInMonth(
            $customerId,
            date('Y'),
            date('n')
        );

        $lastMonth = $this->shipmentRepository->countForCustomerInMonth(
            $customerId,
            date('Y', strtotime('-1 month')),
            date('n', strtotime('-1 month'))
        );

        if ($lastMonth === 0) {
            return $thisMonth > 0 ? 100.0 : 0.0;
        }

        return round((($thisMonth - $lastMonth) / $lastMonth) * 100, 1);
    }

    private function getAccountBalance(int $customerId): float
    {
        // TODO: Implement account balance logic when payment system is ready
        return 2450.0; // Mock data for now
    }

    private function getSuccessRate(int $customerId): float
    {
        $total = $this->getTotalShipments($customerId);
        if ($total === 0) {
            return 100.0;
        }

        $delivered = $this->getDeliveredShipments($customerId);
        return round(($delivered / $total) * 100, 1);
    }
}