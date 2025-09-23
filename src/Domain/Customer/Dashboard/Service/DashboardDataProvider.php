<?php

declare(strict_types=1);

namespace App\Domain\Customer\Dashboard\Service;

use App\Domain\Customer\Dashboard\DTO\DashboardDataDTO;
use App\Domain\Customer\Dashboard\ValueObject\PeriodFilter;
use App\Repository\ShipmentRepository;
use App\Repository\NotificationRepository;
use App\Service\Cache\DashboardCacheService;

class DashboardDataProvider
{
    public function __construct(
        private DashboardStatisticsCalculator $statisticsCalculator,
        private ShipmentRepository $shipmentRepository,
        private NotificationRepository $notificationRepository,
        private DashboardCacheService $cacheService
    ) {}

    public function getDashboardData(int $customerId, PeriodFilter $period): DashboardDataDTO
    {
        return $this->cacheService->getDashboardData($customerId, $period, function() use ($customerId, $period) {
            // Calculate statistics
            $shipmentStats = $this->statisticsCalculator->calculateShipmentStatistics($customerId, $period);
            $financialStats = $this->statisticsCalculator->calculateFinancialStatistics($customerId, $period);

            // Get recent shipments
            $recentShipments = $this->getRecentShipments($customerId);

            // Get notifications
            $notifications = $this->getRecentNotifications($customerId);

            // Get upcoming deliveries
            $upcomingDeliveries = $this->getUpcomingDeliveries($customerId);

            // Get performance metrics
            $performanceMetrics = $this->getPerformanceMetrics($customerId, $period);

            return new DashboardDataDTO(
                customerId: $customerId,
                period: $period,
                shipmentStats: $shipmentStats,
                financialStats: $financialStats,
                recentShipments: $recentShipments,
                notifications: $notifications,
                upcomingDeliveries: $upcomingDeliveries,
                performanceMetrics: $performanceMetrics,
                generatedAt: new \DateTimeImmutable()
            );
        });
    }

    private function getRecentShipments(int $customerId): array
    {
        return $this->cacheService->getRecentShipments($customerId, 10, function() use ($customerId) {
            $shipments = $this->shipmentRepository->findRecentByCustomer($customerId, 10);

            return array_map(function ($shipment) {
                return [
                    'id' => $shipment->getId(),
                    'tracking_number' => $shipment->getTrackingNumber(),
                    'status' => $shipment->getStatus(),
                    'courier_service' => $shipment->getCourierService(),
                    'recipient_name' => $shipment->getRecipientName(),
                    'recipient_city' => $shipment->getRecipientCity(),
                    'created_at' => $shipment->getCreatedAt()->format('c'),
                    'estimated_delivery' => $shipment->getEstimatedDeliveryAt()?->format('c'),
                    'tracking_url' => $this->generateTrackingUrl($shipment)
                ];
            }, $shipments);
        });
    }

    private function getRecentNotifications(int $customerId): array
    {
        return $this->cacheService->getNotifications($customerId, function() use ($customerId) {
            $notifications = $this->notificationRepository->findRecentByCustomer($customerId, 5);

            return array_map(function ($notification) {
                return [
                    'id' => $notification->getId(),
                    'type' => $notification->getType(),
                    'title' => $notification->getTitle(),
                    'message' => $notification->getMessage(),
                    'is_read' => $notification->isRead(),
                    'created_at' => $notification->getCreatedAt()->format('c'),
                    'action_url' => $notification->getActionUrl()
                ];
            }, $notifications);
        });
    }

    private function getUpcomingDeliveries(int $customerId): array
    {
        return $this->cacheService->getUpcomingDeliveries($customerId, function() use ($customerId) {
            $shipments = $this->shipmentRepository->findUpcomingDeliveries($customerId);

            return array_map(function ($shipment) {
                return [
                    'id' => $shipment->getId(),
                    'tracking_number' => $shipment->getTrackingNumber(),
                    'recipient_name' => $shipment->getRecipientName(),
                    'recipient_address' => $shipment->getFullRecipientAddress(),
                    'estimated_delivery' => $shipment->getEstimatedDeliveryAt()?->format('c'),
                    'courier_service' => $shipment->getCourierService(),
                    'status' => $shipment->getStatus(),
                    'days_until_delivery' => $shipment->getEstimatedDeliveryAt()
                        ? $shipment->getEstimatedDeliveryAt()->diff(new \DateTimeImmutable())->days
                        : null
                ];
            }, $shipments);
        });
    }

    private function getPerformanceMetrics(int $customerId, PeriodFilter $period): array
    {
        // Compare with previous period
        $previousPeriod = $this->getPreviousPeriod($period);
        $currentStats = $this->statisticsCalculator->calculateShipmentStatistics($customerId, $period);
        $previousStats = $this->statisticsCalculator->calculateShipmentStatistics($customerId, $previousPeriod);

        return [
            'shipment_growth' => $this->calculateGrowthRate(
                $previousStats->totalShipments,
                $currentStats->totalShipments
            ),
            'success_rate_change' => $currentStats->successRate - $previousStats->successRate,
            'delivery_time_change' => $currentStats->averageDeliveryTime - $previousStats->averageDeliveryTime,
            'top_courier' => $this->getTopCourier($currentStats->courierBreakdown),
            'busiest_day' => $this->getBusiestDay($currentStats->dailyTrend),
            'improvement_suggestions' => $this->generateImprovementSuggestions($currentStats)
        ];
    }

    private function getPreviousPeriod(PeriodFilter $period): PeriodFilter
    {
        $daysDiff = $period->getDaysCount();

        return PeriodFilter::custom(
            $period->startDate->modify("-{$daysDiff} days"),
            $period->endDate->modify("-{$daysDiff} days")
        );
    }

    private function calculateGrowthRate(int $previous, int $current): float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }

    private function getTopCourier(array $courierBreakdown): ?string
    {
        if (empty($courierBreakdown)) {
            return null;
        }

        return array_key_first(array_slice($courierBreakdown, 0, 1, true));
    }

    private function getBusiestDay(array $dailyTrend): ?string
    {
        if (empty($dailyTrend)) {
            return null;
        }

        $maxDay = array_keys($dailyTrend, max($dailyTrend))[0] ?? null;

        return $maxDay ? (new \DateTimeImmutable($maxDay))->format('l, F j') : null;
    }

    private function generateImprovementSuggestions(ShipmentStatistics $stats): array
    {
        $suggestions = [];

        if ($stats->getDelayRate() > 10) {
            $suggestions[] = [
                'type' => 'warning',
                'message' => 'High delay rate detected. Consider switching to faster courier services.',
                'action' => 'Review courier performance'
            ];
        }

        if ($stats->getCancellationRate() > 5) {
            $suggestions[] = [
                'type' => 'warning',
                'message' => 'High cancellation rate. Review order validation process.',
                'action' => 'Improve validation'
            ];
        }

        if ($stats->getSuccessRatePercentage() > 95) {
            $suggestions[] = [
                'type' => 'success',
                'message' => 'Excellent delivery success rate! Keep up the good work.',
                'action' => null
            ];
        }

        return $suggestions;
    }

    private function generateTrackingUrl($shipment): string
    {
        // Generate tracking URL based on courier service
        $baseUrls = [
            'inpost' => 'https://inpost.pl/sledzenie-przesylek?number=',
            'dhl' => 'https://www.dhl.com/track?tracking-id=',
            'poczta' => 'https://emonitoring.poczta-polska.pl/?numer='
        ];

        $baseUrl = $baseUrls[$shipment->getCourierService()] ?? '#';

        return $baseUrl . $shipment->getTrackingNumber();
    }
}