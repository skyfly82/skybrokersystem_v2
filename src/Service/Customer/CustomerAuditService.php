<?php

declare(strict_types=1);

namespace App\Service\Customer;

use App\Entity\Customer;
use App\Entity\CustomerAuditLog;
use App\Repository\CustomerAuditLogRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class CustomerAuditService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CustomerAuditLogRepository $auditLogRepository,
        private readonly RequestStack $requestStack
    ) {
    }

    /**
     * Log audit event
     */
    public function logEvent(
        Customer $customer,
        string $eventType,
        string $eventDescription,
        string $status = 'success',
        ?array $eventData = null,
        ?array $oldData = null,
        ?array $newData = null
    ): CustomerAuditLog {
        $request = $this->requestStack->getCurrentRequest();

        $auditLog = new CustomerAuditLog();
        $auditLog->setCustomer($customer);
        $auditLog->setEventType($eventType);
        $auditLog->setEventDescription($eventDescription);
        $auditLog->setStatus($status);
        $auditLog->setEventData($eventData);
        $auditLog->setOldData($oldData);
        $auditLog->setNewData($newData);

        if ($request) {
            $auditLog->setIpAddress($request->getClientIp());
            $auditLog->setUserAgent($request->headers->get('User-Agent'));
        }

        $this->entityManager->persist($auditLog);
        $this->entityManager->flush();

        return $auditLog;
    }

    /**
     * Log successful login
     */
    public function logSuccessfulLogin(Customer $customer): void
    {
        $this->logEvent(
            $customer,
            'login_success',
            'Użytkownik zalogował się pomyślnie'
        );
    }

    /**
     * Log failed login attempt
     */
    public function logFailedLogin(Customer $customer, string $reason = 'Nieprawidłowe dane logowania'): void
    {
        $this->logEvent(
            $customer,
            'login_failed',
            'Nieudana próba logowania: ' . $reason,
            'failed'
        );
    }

    /**
     * Log password change
     */
    public function logPasswordChange(Customer $customer): void
    {
        $this->logEvent(
            $customer,
            'password_change',
            'Użytkownik zmienił hasło'
        );
    }

    /**
     * Log email change
     */
    public function logEmailChange(Customer $customer, string $oldEmail, string $newEmail): void
    {
        $this->logEvent(
            $customer,
            'email_change',
            'Zmiana adresu email',
            'success',
            null,
            ['email' => $oldEmail],
            ['email' => $newEmail]
        );
    }

    /**
     * Log company address change
     */
    public function logCompanyAddressChange(Customer $customer, array $oldAddress, array $newAddress): void
    {
        $this->logEvent(
            $customer,
            'company_address_change',
            'Zmiana adresu firmy',
            'success',
            null,
            $oldAddress,
            $newAddress
        );
    }

    /**
     * Log contact email change
     */
    public function logContactEmailChange(Customer $customer, string $oldEmail, string $newEmail): void
    {
        $this->logEvent(
            $customer,
            'contact_email_change',
            'Zmiana email kontaktowego',
            'success',
            null,
            ['contact_email' => $oldEmail],
            ['contact_email' => $newEmail]
        );
    }

    /**
     * Log bank account change
     */
    public function logBankAccountChange(Customer $customer, ?array $oldBankData, array $newBankData): void
    {
        $this->logEvent(
            $customer,
            'bank_account_change',
            'Zmiana danych rachunku bankowego',
            'success',
            null,
            $oldBankData,
            $newBankData
        );
    }

    /**
     * Log COD settings change
     */
    public function logCodSettingsChange(Customer $customer, array $oldSettings, array $newSettings): void
    {
        $this->logEvent(
            $customer,
            'cod_settings_change',
            'Zmiana ustawień pobrania gotówkowego',
            'success',
            null,
            $oldSettings,
            $newSettings
        );
    }

    /**
     * Log profile update
     */
    public function logProfileUpdate(Customer $customer, array $changedFields): void
    {
        $description = 'Aktualizacja profilu: ' . implode(', ', $changedFields);

        $this->logEvent(
            $customer,
            'profile_update',
            $description,
            'success',
            ['changed_fields' => $changedFields]
        );
    }

    /**
     * Log shipping address operations
     */
    public function logShippingAddressAdd(Customer $customer, array $addressData): void
    {
        $this->logEvent(
            $customer,
            'shipping_address_add',
            'Dodanie nowego adresu wysyłki',
            'success',
            null,
            null,
            $addressData
        );
    }

    public function logShippingAddressEdit(Customer $customer, array $oldData, array $newData): void
    {
        $this->logEvent(
            $customer,
            'shipping_address_edit',
            'Edycja adresu wysyłki',
            'success',
            null,
            $oldData,
            $newData
        );
    }

    public function logShippingAddressDelete(Customer $customer, array $addressData): void
    {
        $this->logEvent(
            $customer,
            'shipping_address_delete',
            'Usunięcie adresu wysyłki',
            'success',
            null,
            $addressData,
            null
        );
    }

    /**
     * Log notification settings change
     */
    public function logNotificationSettingsChange(Customer $customer, array $oldSettings, array $newSettings): void
    {
        $this->logEvent(
            $customer,
            'notification_settings_change',
            'Zmiana ustawień powiadomień',
            'success',
            null,
            $oldSettings,
            $newSettings
        );
    }

    /**
     * Get audit logs for customer with pagination
     */
    public function getAuditLogs(
        Customer $customer,
        int $page = 1,
        int $limit = 50,
        ?string $eventType = null,
        ?\DateTimeInterface $fromDate = null,
        ?\DateTimeInterface $toDate = null
    ): array {
        return $this->auditLogRepository->findByCustomerPaginated(
            $customer,
            $page,
            $limit,
            $eventType,
            $fromDate,
            $toDate
        );
    }

    /**
     * Get audit statistics
     */
    public function getAuditStatistics(Customer $customer, ?\DateTimeInterface $fromDate = null): array
    {
        return $this->auditLogRepository->getAuditStatistics($customer, $fromDate);
    }

    /**
     * Get recent login attempts
     */
    public function getRecentLoginAttempts(Customer $customer, int $limit = 10): array
    {
        return $this->auditLogRepository->getRecentLoginAttempts($customer, $limit);
    }

    /**
     * Get available event types for filtering
     */
    public function getAvailableEventTypes(Customer $customer): array
    {
        return $this->auditLogRepository->getAvailableEventTypes($customer);
    }

    /**
     * Export audit logs
     */
    public function exportAuditLogs(
        Customer $customer,
        ?\DateTimeInterface $fromDate = null,
        ?\DateTimeInterface $toDate = null
    ): array {
        return $this->auditLogRepository->exportAuditLogs($customer, $fromDate, $toDate);
    }

    /**
     * Clean old audit logs (for maintenance)
     */
    public function cleanOldLogs(\DateTimeInterface $beforeDate): int
    {
        return $this->auditLogRepository->cleanOldLogs($beforeDate);
    }

    /**
     * Get security summary for customer
     */
    public function getSecuritySummary(Customer $customer): array
    {
        $lastWeek = new \DateTime('-7 days');
        $lastMonth = new \DateTime('-30 days');

        $recentLogins = $this->auditLogRepository->getRecentLoginAttempts($customer, 5);
        $failedLogins = $this->auditLogRepository->getFailedLoginAttempts($customer, $lastMonth);
        $weeklyStats = $this->auditLogRepository->getAuditStatistics($customer, $lastWeek);

        return [
            'recent_logins' => $recentLogins,
            'failed_logins_count' => count($failedLogins),
            'failed_logins' => array_slice($failedLogins, 0, 5),
            'weekly_activity' => $weeklyStats,
        ];
    }
}