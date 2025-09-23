<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Security;
use Psr\Log\LoggerInterface;

#[AsEventListener(event: 'kernel.controller')]
class DashboardSecurityListener
{
    public function __construct(
        private AuthorizationCheckerInterface $authorizationChecker,
        private Security $security,
        private LoggerInterface $logger
    ) {}

    public function onKernelController(ControllerEvent $event): void
    {
        $controller = $event->getController();

        // Skip if not an array (closure, invokable object, etc.)
        if (!is_array($controller)) {
            return;
        }

        $controllerObject = $controller[0];
        $method = $controller[1];

        // Only check our customer dashboard controllers
        if (!str_contains(get_class($controllerObject), 'Customer\\Dashboard')) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->get('_route');

        // Log dashboard access attempts
        $this->logger->info('Customer dashboard access attempt', [
            'route' => $route,
            'method' => $method,
            'user_id' => $this->security->getUser()?->getId(),
            'ip' => $request->getClientIp(),
            'user_agent' => $request->headers->get('User-Agent')
        ]);

        // Check for suspicious activity patterns
        $this->checkSuspiciousActivity($request);

        // Validate customer context
        $this->validateCustomerContext($request);
    }

    private function checkSuspiciousActivity($request): void
    {
        $user = $this->security->getUser();
        if (!$user) {
            return;
        }

        // Check for rapid requests (simple rate limiting)
        $session = $request->getSession();
        $lastRequest = $session->get('last_dashboard_request', 0);
        $currentTime = time();

        if ($currentTime - $lastRequest < 1) { // Less than 1 second
            $this->logger->warning('Rapid dashboard requests detected', [
                'user_id' => $user->getId(),
                'ip' => $request->getClientIp()
            ]);

            throw new AccessDeniedHttpException('Too many requests. Please slow down.');
        }

        $session->set('last_dashboard_request', $currentTime);
    }

    private function validateCustomerContext($request): void
    {
        $user = $this->security->getUser();

        if (!$user || !method_exists($user, 'getCustomer')) {
            return;
        }

        $customer = $user->getCustomer();

        if (!$customer) {
            $this->logger->error('Dashboard access without customer context', [
                'user_id' => $user->getId(),
                'route' => $request->attributes->get('_route')
            ]);

            throw new AccessDeniedHttpException('Invalid customer context.');
        }

        if ($customer->getStatus() !== 'active') {
            $this->logger->warning('Dashboard access with inactive customer', [
                'user_id' => $user->getId(),
                'customer_id' => $customer->getId(),
                'customer_status' => $customer->getStatus()
            ]);

            throw new AccessDeniedHttpException('Customer account is not active.');
        }
    }
}