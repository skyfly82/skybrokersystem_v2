<?php

declare(strict_types=1);

namespace App\Controller\Customer;

use App\Service\Customer\CustomerAuditService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Customer Account Controller
 */
#[Route('/customer/account', name: 'customer_account_')]
#[IsGranted('ROLE_CUSTOMER_USER')]
class AccountController extends AbstractController
{
    public function __construct(
        private readonly CustomerAuditService $auditService
    ) {
    }
    /**
     * Profile Settings page
     */
    #[Route('/profile', name: 'profile_settings', methods: ['GET'])]
    public function profileSettings(): Response
    {
        $user = $this->getUser();
        $customer = $user->getCustomer();

        return $this->render('customer/account/profile_settings.html.twig', [
            'user' => $user,
            'customer' => $customer
        ]);
    }

    /**
     * Financial Settings page
     */
    #[Route('/financial', name: 'financial_settings', methods: ['GET'])]
    public function financialSettings(): Response
    {
        $user = $this->getUser();
        $customer = $user->getCustomer();

        // Generate virtual account number based on customer ID
        $virtualAccountNumber = $this->generateVirtualAccountNumber($customer->getId());

        return $this->render('customer/account/financial_settings.html.twig', [
            'user' => $user,
            'customer' => $customer,
            'virtualAccountNumber' => $virtualAccountNumber,
            'codAccount' => $this->getCodAccount($customer),
            'settlementAccount' => $this->getSettlementAccount($customer)
        ]);
    }

    /**
     * Preferences page
     */
    #[Route('/preferences', name: 'preferences', methods: ['GET'])]
    public function preferences(): Response
    {
        $user = $this->getUser();

        return $this->render('customer/account/preferences.html.twig', [
            'user' => $user
        ]);
    }

    /**
     * Change password page
     */
    #[Route('/password', name: 'change_password', methods: ['GET', 'POST'])]
    public function changePassword(Request $request): Response
    {
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            $data = json_decode($request->getContent(), true);

            // Here you would validate and change the password
            // For demo purposes, just log the audit event
            $this->auditService->logPasswordChange($user->getCustomer());

            return $this->json(['success' => true, 'message' => 'Hasło zostało zmienione']);
        }

        return $this->render('customer/account/change_password.html.twig', [
            'user' => $user
        ]);
    }

    /**
     * Update profile data
     */
    #[Route('/profile/update', name: 'profile_update', methods: ['POST'])]
    public function updateProfile(Request $request): Response
    {
        $user = $this->getUser();
        $customer = $user->getCustomer();
        $data = json_decode($request->getContent(), true);

        $changedFields = [];

        // Track changes for audit
        if (isset($data['email']) && $data['email'] !== $user->getEmail()) {
            $oldEmail = $user->getEmail();
            // Here you would update the email
            $this->auditService->logEmailChange($customer, $oldEmail, $data['email']);
            $changedFields[] = 'email';
        }

        if (isset($data['company_address'])) {
            $oldAddress = [
                'street' => $customer->getAddress(),
                'city' => $customer->getCity(),
                'postal_code' => $customer->getPostalCode(),
                'country' => $customer->getCountry(),
            ];

            $newAddress = $data['company_address'];

            // Here you would update the company address
            $this->auditService->logCompanyAddressChange($customer, $oldAddress, $newAddress);
            $changedFields[] = 'company_address';
        }

        if (isset($data['contact_email']) && $data['contact_email'] !== $customer->getContactEmail()) {
            $oldContactEmail = $customer->getContactEmail();
            // Here you would update the contact email
            $this->auditService->logContactEmailChange($customer, $oldContactEmail, $data['contact_email']);
            $changedFields[] = 'contact_email';
        }

        if (!empty($changedFields)) {
            $this->auditService->logProfileUpdate($customer, $changedFields);
        }

        return $this->json(['success' => true, 'message' => 'Profil został zaktualizowany']);
    }

    /**
     * Update bank account data
     */
    #[Route('/financial/bank-account', name: 'update_bank_account', methods: ['POST'])]
    public function updateBankAccount(Request $request): Response
    {
        $user = $this->getUser();
        $customer = $user->getCustomer();
        $data = json_decode($request->getContent(), true);

        $oldBankData = [
            'cod_account' => $this->getCodAccount($customer),
            'settlement_account' => $this->getSettlementAccount($customer),
        ];

        $newBankData = [
            'cod_account' => $data['cod_account'] ?? null,
            'settlement_account' => $data['settlement_account'] ?? null,
        ];

        // Here you would update the bank account data in database

        $this->auditService->logBankAccountChange($customer, $oldBankData, $newBankData);

        return $this->json(['success' => true, 'message' => 'Dane rachunku bankowego zostały zaktualizowane']);
    }

    /**
     * Update COD settings
     */
    #[Route('/financial/cod-settings', name: 'update_cod_settings', methods: ['POST'])]
    public function updateCodSettings(Request $request): Response
    {
        $user = $this->getUser();
        $customer = $user->getCustomer();
        $data = json_decode($request->getContent(), true);

        $oldSettings = [
            'cod_enabled' => true, // This would come from database
            'cod_limit' => 5000,
            'cod_fee_percentage' => 2.5,
        ];

        $newSettings = [
            'cod_enabled' => $data['cod_enabled'] ?? true,
            'cod_limit' => $data['cod_limit'] ?? 5000,
            'cod_fee_percentage' => $data['cod_fee_percentage'] ?? 2.5,
        ];

        // Here you would update the COD settings in database

        $this->auditService->logCodSettingsChange($customer, $oldSettings, $newSettings);

        return $this->json(['success' => true, 'message' => 'Ustawienia pobrania zostały zaktualizowane']);
    }

    /**
     * Company users management
     */
    #[Route('/users', name: 'company_users', methods: ['GET'])]
    public function companyUsers(): Response
    {
        $user = $this->getUser();
        $customer = $user->getCustomer();

        // Check if user can manage other users (is primary or admin)
        $canManageUsers = $user->getCustomerRole() === 'owner' || $user->getCustomerRole() === 'admin';

        return $this->render('customer/account/company_users.html.twig', [
            'user' => $user,
            'customer' => $customer,
            'canManageUsers' => $canManageUsers
        ]);
    }

    /**
     * Generate virtual account number for customer
     */
    private function generateVirtualAccountNumber(int $customerId): array
    {
        // Base account number for Sky Broker (example)
        $baseAccount = '12116022020000000';

        // Add customer ID as suffix (padded to 9 digits)
        $customerSuffix = str_pad((string)$customerId, 9, '0', STR_PAD_LEFT);

        $fullNumber = $baseAccount . $customerSuffix;

        return [
            'raw' => $fullNumber,
            'formatted' => chunk_split($fullNumber, 4, ' '),
            'iban' => 'PL' . $fullNumber
        ];
    }

    /**
     * Get COD return account for customer
     */
    private function getCodAccount($customer): ?string
    {
        // This would typically come from customer settings
        // For now return null - will be implemented when financial settings are added
        return null;
    }

    /**
     * Get settlement account for customer
     */
    private function getSettlementAccount($customer): ?string
    {
        // This would typically come from customer settings
        // For now return null - will be implemented when financial settings are added
        return null;
    }
}