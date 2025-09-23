<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Customer;
use App\Entity\CustomerUser;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class CustomerDashboardVoter extends Voter
{
    public const ACCESS_DASHBOARD = 'ACCESS_DASHBOARD';
    public const VIEW_STATISTICS = 'VIEW_STATISTICS';
    public const VIEW_SHIPMENTS = 'VIEW_SHIPMENTS';
    public const VIEW_FINANCIALS = 'VIEW_FINANCIALS';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [
            self::ACCESS_DASHBOARD,
            self::VIEW_STATISTICS,
            self::VIEW_SHIPMENTS,
            self::VIEW_FINANCIALS
        ]) && ($subject instanceof Customer || $subject === null);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof CustomerUser) {
            return false;
        }

        // Check if user has an active customer association
        $customer = $user->getCustomer();
        if (!$customer || $customer->getStatus() !== 'active') {
            return false;
        }

        // If subject is provided, ensure user can only access their own customer data
        if ($subject instanceof Customer && $subject->getId() !== $customer->getId()) {
            return false;
        }

        return match ($attribute) {
            self::ACCESS_DASHBOARD => $this->canAccessDashboard($user),
            self::VIEW_STATISTICS => $this->canViewStatistics($user),
            self::VIEW_SHIPMENTS => $this->canViewShipments($user),
            self::VIEW_FINANCIALS => $this->canViewFinancials($user),
            default => false
        };
    }

    private function canAccessDashboard(CustomerUser $user): bool
    {
        // Basic dashboard access - all active customer users
        return $user->isActive() && $user->getCustomer()?->getStatus() === 'active';
    }

    private function canViewStatistics(CustomerUser $user): bool
    {
        // Statistics viewing - requires dashboard access
        if (!$this->canAccessDashboard($user)) {
            return false;
        }

        // Check role-based permissions
        $roles = $user->getRoles();

        return in_array('ROLE_CUSTOMER_ADMIN', $roles) ||
               in_array('ROLE_CUSTOMER_MANAGER', $roles) ||
               in_array('ROLE_CUSTOMER_USER', $roles);
    }

    private function canViewShipments(CustomerUser $user): bool
    {
        // Shipment viewing - basic requirement
        return $this->canAccessDashboard($user);
    }

    private function canViewFinancials(CustomerUser $user): bool
    {
        // Financial data - requires elevated permissions
        if (!$this->canAccessDashboard($user)) {
            return false;
        }

        $roles = $user->getRoles();

        return in_array('ROLE_CUSTOMER_ADMIN', $roles) ||
               in_array('ROLE_CUSTOMER_MANAGER', $roles);
    }
}