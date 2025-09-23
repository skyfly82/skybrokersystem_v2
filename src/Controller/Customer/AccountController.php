<?php

declare(strict_types=1);

namespace App\Controller\Customer;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Customer Account Controller
 */
#[Route('/customer/account', name: 'customer_account_')]
#[IsGranted('ROLE_CUSTOMER_USER')]
class AccountController extends AbstractController
{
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
    public function changePassword(): Response
    {
        $user = $this->getUser();

        return $this->render('customer/account/change_password.html.twig', [
            'user' => $user
        ]);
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