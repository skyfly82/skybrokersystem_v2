<?php

declare(strict_types=1);

namespace App\Controller\Customer;

use App\Service\Customer\CustomerAuditService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Customer Audit Controller
 * Provides access to audit logs and security information for customers
 */
#[Route('/customer/account/audit', name: 'customer_audit_')]
#[IsGranted('ROLE_CUSTOMER_USER')]
class AuditController extends AbstractController
{
    public function __construct(
        private readonly CustomerAuditService $auditService
    ) {
    }

    /**
     * Main audit log page
     */
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $customer = $this->getUser()->getCustomer();
        $page = (int) $request->query->get('page', 1);
        $eventType = $request->query->get('event_type');
        $fromDate = $request->query->get('from_date');
        $toDate = $request->query->get('to_date');

        // Parse dates
        $fromDateTime = null;
        $toDateTime = null;

        if ($fromDate) {
            try {
                $fromDateTime = new \DateTime($fromDate . ' 00:00:00');
            } catch (\Exception $e) {
                $fromDateTime = null;
            }
        }

        if ($toDate) {
            try {
                $toDateTime = new \DateTime($toDate . ' 23:59:59');
            } catch (\Exception $e) {
                $toDateTime = null;
            }
        }

        // Get audit logs
        $auditData = $this->auditService->getAuditLogs(
            $customer,
            $page,
            20,
            $eventType,
            $fromDateTime,
            $toDateTime
        );

        // Get available event types for filter
        $eventTypes = $this->auditService->getAvailableEventTypes($customer);

        // Get security summary
        $securitySummary = $this->auditService->getSecuritySummary($customer);

        return $this->render('customer/account/audit/index.html.twig', [
            'audit_data' => $auditData,
            'event_types' => $eventTypes,
            'security_summary' => $securitySummary,
            'current_filters' => [
                'event_type' => $eventType,
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
            'user' => $this->getUser(),
        ]);
    }

    /**
     * Security overview page
     */
    #[Route('/security', name: 'security', methods: ['GET'])]
    public function security(): Response
    {
        $customer = $this->getUser()->getCustomer();
        $securitySummary = $this->auditService->getSecuritySummary($customer);
        $recentLogins = $this->auditService->getRecentLoginAttempts($customer, 20);

        return $this->render('customer/account/audit/security.html.twig', [
            'security_summary' => $securitySummary,
            'recent_logins' => $recentLogins,
            'user' => $this->getUser(),
        ]);
    }

    /**
     * Export audit logs
     */
    #[Route('/export', name: 'export', methods: ['GET', 'POST'])]
    public function export(Request $request): Response
    {
        $customer = $this->getUser()->getCustomer();

        if ($request->isMethod('POST')) {
            $fromDate = $request->request->get('from_date');
            $toDate = $request->request->get('to_date');
            $format = $request->request->get('format', 'json');

            // Parse dates
            $fromDateTime = null;
            $toDateTime = null;

            if ($fromDate) {
                try {
                    $fromDateTime = new \DateTime($fromDate . ' 00:00:00');
                } catch (\Exception $e) {
                    $fromDateTime = null;
                }
            }

            if ($toDate) {
                try {
                    $toDateTime = new \DateTime($toDate . ' 23:59:59');
                } catch (\Exception $e) {
                    $toDateTime = null;
                }
            }

            // Export data
            $exportData = $this->auditService->exportAuditLogs($customer, $fromDateTime, $toDateTime);

            $filename = sprintf(
                'audit_log_%s_%s.%s',
                $customer->getId(),
                date('Y-m-d'),
                $format
            );

            if ($format === 'csv') {
                return $this->exportCsv($exportData, $filename);
            } else {
                return $this->exportJson($exportData, $filename);
            }
        }

        return $this->render('customer/account/audit/export.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    /**
     * AJAX endpoint for audit log details
     */
    #[Route('/details/{id}', name: 'details', methods: ['GET'])]
    public function details(int $id): JsonResponse
    {
        $customer = $this->getUser()->getCustomer();

        // Find the audit log (security check)
        $auditLog = $this->auditService->getAuditLogs($customer, 1, 1000)['items'] ?? [];
        $targetLog = null;

        foreach ($auditLog as $log) {
            if ($log->getId() === $id) {
                $targetLog = $log;
                break;
            }
        }

        if (!$targetLog) {
            return new JsonResponse(['error' => 'Audit log not found'], 404);
        }

        return new JsonResponse([
            'id' => $targetLog->getId(),
            'event_type' => $targetLog->getEventType(),
            'event_type_display' => $targetLog->getEventTypeDisplayName(),
            'event_description' => $targetLog->getEventDescription(),
            'status' => $targetLog->getStatus(),
            'status_display' => $targetLog->getStatusDisplayName(),
            'ip_address' => $targetLog->getIpAddress(),
            'user_agent' => $targetLog->getUserAgent(),
            'created_at' => $targetLog->getCreatedAt()?->format('Y-m-d H:i:s'),
            'event_data' => $targetLog->getEventData(),
            'old_data' => $targetLog->getOldData(),
            'new_data' => $targetLog->getNewData(),
        ]);
    }

    /**
     * Statistics API endpoint
     */
    #[Route('/api/statistics', name: 'api_statistics', methods: ['GET'])]
    public function statistics(Request $request): JsonResponse
    {
        $customer = $this->getUser()->getCustomer();
        $days = (int) $request->query->get('days', 30);

        $fromDate = new \DateTime("-{$days} days");
        $statistics = $this->auditService->getAuditStatistics($customer, $fromDate);

        // Process statistics for chart display
        $processedStats = [];
        foreach ($statistics as $stat) {
            $eventType = $stat['eventType'];
            $status = $stat['status'];
            $count = (int) $stat['count'];

            if (!isset($processedStats[$eventType])) {
                $processedStats[$eventType] = ['success' => 0, 'failed' => 0];
            }

            $processedStats[$eventType][$status] = $count;
        }

        return new JsonResponse([
            'statistics' => $processedStats,
            'period_days' => $days,
            'generated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Export data as CSV
     */
    private function exportCsv(array $data, string $filename): Response
    {
        $response = new Response();
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

        $csv = fopen('php://temp', 'w+');

        // CSV headers
        fputcsv($csv, [
            'ID',
            'Typ zdarzenia',
            'Opis',
            'Status',
            'Adres IP',
            'Przeglądarka',
            'Data utworzenia',
        ]);

        // CSV data
        foreach ($data as $row) {
            fputcsv($csv, [
                $row['id'],
                $row['event_type'],
                $row['event_description'],
                $row['status'],
                $row['ip_address'],
                $row['user_agent'],
                $row['created_at'],
            ]);
        }

        rewind($csv);
        $response->setContent(stream_get_contents($csv));
        fclose($csv);

        return $response;
    }

    /**
     * Export data as JSON
     */
    private function exportJson(array $data, string $filename): Response
    {
        $response = new JsonResponse($data);
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

        return $response;
    }
}