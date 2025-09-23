<?php

declare(strict_types=1);

namespace App\Controller\Api\Customer;

use App\Domain\Customer\Dashboard\Service\DashboardDataProvider;
use App\Domain\Customer\Dashboard\ValueObject\PeriodFilter;
use App\Domain\Customer\Dashboard\ValueObject\PeriodType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Security\CustomerDashboardVoter;
use Psr\Log\LoggerInterface;

#[Route('/api/customer/dashboard', name: 'api_customer_dashboard_')]
#[IsGranted('ROLE_CUSTOMER')]
class DashboardController extends AbstractController
{
    public function __construct(
        private DashboardDataProvider $dashboardDataProvider,
        private LoggerInterface $logger
    ) {}

    #[Route('', name: 'overview', methods: ['GET'])]
    public function overview(Request $request): JsonResponse
    {
        try {
            $customerId = $this->getCustomerId();
            $period = $this->getPeriodFromRequest($request);

            $dashboardData = $this->dashboardDataProvider->getDashboardData($customerId, $period);

            return $this->json([
                'success' => true,
                'data' => $dashboardData->toArray()
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Dashboard overview error', [
                'error' => $e->getMessage(),
                'customer_id' => $this->getCustomerId(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Failed to load dashboard data'
            ], 500);
        }
    }

    #[Route('/statistics', name: 'statistics', methods: ['GET'])]
    public function statistics(Request $request): JsonResponse
    {
        try {
            $customerId = $this->getCustomerId();

            // Check permissions for viewing statistics
            $this->denyAccessUnlessGranted(CustomerDashboardVoter::VIEW_STATISTICS);

            $period = $this->getPeriodFromRequest($request);

            $dashboardData = $this->dashboardDataProvider->getDashboardData($customerId, $period);

            return $this->json([
                'success' => true,
                'data' => [
                    'shipment_statistics' => $dashboardData->shipmentStats->toArray(),
                    'financial_statistics' => $this->isGranted(CustomerDashboardVoter::VIEW_FINANCIALS)
                        ? $dashboardData->financialStats->toArray()
                        : ['message' => 'Access denied to financial data'],
                    'performance_metrics' => $dashboardData->performanceMetrics,
                    'period' => $dashboardData->period->toArray(),
                    'generated_at' => $dashboardData->generatedAt->format('c')
                ]
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Dashboard statistics error', [
                'error' => $e->getMessage(),
                'customer_id' => $this->getCustomerId()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Failed to load statistics'
            ], 500);
        }
    }

    #[Route('/shipments/recent', name: 'recent_shipments', methods: ['GET'])]
    public function recentShipments(Request $request): JsonResponse
    {
        try {
            $customerId = $this->getCustomerId();
            $limit = (int) $request->query->get('limit', 10);
            $limit = min($limit, 50); // Max 50 items

            $period = PeriodFilter::thisMonth(); // Default to this month
            $dashboardData = $this->dashboardDataProvider->getDashboardData($customerId, $period);

            $recentShipments = array_slice($dashboardData->recentShipments, 0, $limit);

            return $this->json([
                'success' => true,
                'data' => [
                    'shipments' => $recentShipments,
                    'total_count' => count($dashboardData->recentShipments),
                    'limit' => $limit
                ]
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Recent shipments error', [
                'error' => $e->getMessage(),
                'customer_id' => $this->getCustomerId()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Failed to load recent shipments'
            ], 500);
        }
    }

    #[Route('/deliveries/upcoming', name: 'upcoming_deliveries', methods: ['GET'])]
    public function upcomingDeliveries(): JsonResponse
    {
        try {
            $customerId = $this->getCustomerId();
            $period = PeriodFilter::thisWeek();

            $dashboardData = $this->dashboardDataProvider->getDashboardData($customerId, $period);

            return $this->json([
                'success' => true,
                'data' => [
                    'deliveries' => $dashboardData->upcomingDeliveries,
                    'count' => count($dashboardData->upcomingDeliveries)
                ]
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Upcoming deliveries error', [
                'error' => $e->getMessage(),
                'customer_id' => $this->getCustomerId()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Failed to load upcoming deliveries'
            ], 500);
        }
    }

    #[Route('/notifications', name: 'notifications', methods: ['GET'])]
    public function notifications(): JsonResponse
    {
        try {
            $customerId = $this->getCustomerId();
            $period = PeriodFilter::today();

            $dashboardData = $this->dashboardDataProvider->getDashboardData($customerId, $period);

            return $this->json([
                'success' => true,
                'data' => [
                    'notifications' => $dashboardData->notifications,
                    'unread_count' => count(array_filter(
                        $dashboardData->notifications,
                        fn($notification) => !$notification['is_read']
                    ))
                ]
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Notifications error', [
                'error' => $e->getMessage(),
                'customer_id' => $this->getCustomerId()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Failed to load notifications'
            ], 500);
        }
    }

    #[Route('/analytics/trends', name: 'analytics_trends', methods: ['GET'])]
    public function analyticsTrends(Request $request): JsonResponse
    {
        try {
            $customerId = $this->getCustomerId();
            $period = $this->getPeriodFromRequest($request);

            $dashboardData = $this->dashboardDataProvider->getDashboardData($customerId, $period);

            return $this->json([
                'success' => true,
                'data' => [
                    'daily_shipment_trend' => $dashboardData->shipmentStats->dailyTrend,
                    'monthly_spending_trend' => $dashboardData->financialStats->monthlySpendingTrend,
                    'courier_performance' => $dashboardData->shipmentStats->courierBreakdown,
                    'cost_breakdown' => $dashboardData->financialStats->costBreakdown,
                    'performance_metrics' => $dashboardData->performanceMetrics
                ]
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Analytics trends error', [
                'error' => $e->getMessage(),
                'customer_id' => $this->getCustomerId()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Failed to load analytics trends'
            ], 500);
        }
    }

    #[Route('/widgets/{widget}', name: 'widget', methods: ['GET'])]
    public function widget(string $widget, Request $request): JsonResponse
    {
        try {
            $customerId = $this->getCustomerId();
            $period = $this->getPeriodFromRequest($request);

            $dashboardData = $this->dashboardDataProvider->getDashboardData($customerId, $period);

            $widgetData = match ($widget) {
                'summary' => [
                    'total_shipments' => $dashboardData->shipmentStats->totalShipments,
                    'success_rate' => $dashboardData->shipmentStats->getSuccessRatePercentage(),
                    'total_spent' => $dashboardData->financialStats->getFormattedTotalSpent(),
                    'average_delivery_time' => $dashboardData->shipmentStats->averageDeliveryTime
                ],
                'status-breakdown' => [
                    'data' => $dashboardData->shipmentStats->statusBreakdown,
                    'chart_type' => 'pie'
                ],
                'courier-performance' => [
                    'data' => $dashboardData->shipmentStats->courierBreakdown,
                    'chart_type' => 'bar'
                ],
                'spending-trend' => [
                    'data' => $dashboardData->financialStats->monthlySpendingTrend,
                    'chart_type' => 'line'
                ],
                'recent-activity' => [
                    'shipments' => array_slice($dashboardData->recentShipments, 0, 5),
                    'notifications' => array_slice($dashboardData->notifications, 0, 3)
                ],
                default => throw new \InvalidArgumentException("Unknown widget: {$widget}")
            };

            return $this->json([
                'success' => true,
                'widget' => $widget,
                'data' => $widgetData,
                'updated_at' => $dashboardData->generatedAt->format('c')
            ]);

        } catch (\InvalidArgumentException $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);

        } catch (\Exception $e) {
            $this->logger->error('Widget error', [
                'error' => $e->getMessage(),
                'widget' => $widget,
                'customer_id' => $this->getCustomerId()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Failed to load widget data'
            ], 500);
        }
    }

    #[Route('/refresh', name: 'refresh', methods: ['POST'])]
    public function refresh(Request $request): JsonResponse
    {
        try {
            $customerId = $this->getCustomerId();
            $period = $this->getPeriodFromRequest($request);

            // Force refresh by bypassing cache
            $dashboardData = $this->dashboardDataProvider->getDashboardData($customerId, $period);

            return $this->json([
                'success' => true,
                'message' => 'Dashboard data refreshed successfully',
                'refreshed_at' => $dashboardData->generatedAt->format('c')
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Dashboard refresh error', [
                'error' => $e->getMessage(),
                'customer_id' => $this->getCustomerId()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Failed to refresh dashboard data'
            ], 500);
        }
    }

    private function getCustomerId(): int
    {
        $user = $this->getUser();

        if (!$user || !method_exists($user, 'getCustomer')) {
            throw new \RuntimeException('Customer user not found or invalid');
        }

        $customer = $user->getCustomer();
        if (!$customer) {
            throw new \RuntimeException('Customer not associated with user');
        }

        return $customer->getId();
    }

    private function getPeriodFromRequest(Request $request): PeriodFilter
    {
        $periodType = $request->query->get('period', 'month');
        $startDate = $request->query->get('start_date');
        $endDate = $request->query->get('end_date');

        // If custom dates are provided
        if ($startDate && $endDate) {
            try {
                return PeriodFilter::custom(
                    new \DateTimeImmutable($startDate),
                    new \DateTimeImmutable($endDate)
                );
            } catch (\Exception $e) {
                throw new \InvalidArgumentException('Invalid date format. Use Y-m-d format.');
            }
        }

        // Use predefined periods
        return match ($periodType) {
            'today' => PeriodFilter::today(),
            'week' => PeriodFilter::thisWeek(),
            'month' => PeriodFilter::thisMonth(),
            'quarter' => PeriodFilter::thisQuarter(),
            'year' => PeriodFilter::thisYear(),
            default => PeriodFilter::thisMonth()
        };
    }
}