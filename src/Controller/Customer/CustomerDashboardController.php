<?php

declare(strict_types=1);

namespace App\Controller\Customer;

use App\Service\Customer\DashboardService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Customer Dashboard Controller
 */
#[Route('/customer', name: 'customer_')]
#[IsGranted('ROLE_CUSTOMER_USER')]
class CustomerDashboardController extends AbstractController
{
    public function __construct(
        private DashboardService $dashboardService
    ) {}

    /**
     * Customer dashboard main page
     */
    #[Route('/dashboard', name: 'dashboard', methods: ['GET'])]
    public function dashboard(): Response
    {
        $user = $this->getUser();
        $stats = $this->dashboardService->getDashboardStats($user);
        $recentShipments = $this->dashboardService->getRecentShipments($user);

        return $this->render('customer/dashboard.html.twig', [
            'user' => $user,
            'customer' => $user->getCustomer(),
            'stats' => $stats,
            'recentShipments' => $recentShipments
        ]);
    }

    /**
     * API endpoint for dashboard statistics
     */
    #[Route('/api/dashboard/stats', name: 'api_dashboard_stats', methods: ['GET'])]
    public function getDashboardStats(): JsonResponse
    {
        $user = $this->getUser();
        $stats = $this->dashboardService->getDashboardStats($user);

        return $this->json($stats);
    }

    /**
     * API endpoint for monthly activity chart data
     */
    #[Route('/api/dashboard/monthly-activity', name: 'api_dashboard_monthly_activity', methods: ['GET'])]
    public function getMonthlyActivity(): JsonResponse
    {
        $user = $this->getUser();
        $data = $this->dashboardService->getMonthlyActivity($user);

        return $this->json($data);
    }

    /**
     * API endpoint for status distribution chart data
     */
    #[Route('/api/dashboard/status-distribution', name: 'api_dashboard_status_distribution', methods: ['GET'])]
    public function getStatusDistribution(): JsonResponse
    {
        $user = $this->getUser();
        $data = $this->dashboardService->getStatusDistribution($user);

        return $this->json($data);
    }

    /**
     * Customer shipments list
     */
    #[Route('/shipments', name: 'shipments', methods: ['GET'])]
    public function shipments(): Response
    {
        return $this->render('customer/shipments.html.twig', [
            'user' => $this->getUser(),
            'customer' => $this->getUser()->getCustomer()
        ]);
    }

    /**
     * Redirect to shipment success page
     */
    #[Route('/shipment/{id}/success', name: 'shipment_success', methods: ['GET'])]
    public function shipmentSuccess(int $id): Response
    {
        return $this->redirectToRoute('customer_shipment_wizard_success', ['id' => $id]);
    }
}