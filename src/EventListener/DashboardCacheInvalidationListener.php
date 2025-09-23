<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Event\DashboardEvent;
use App\Event\ShipmentStatusChangedEvent;
use App\Event\NewOrderCreatedEvent;
use App\Event\PaymentProcessedEvent;
use App\Event\NotificationCreatedEvent;
use App\Service\Cache\DashboardCacheService;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Psr\Log\LoggerInterface;

class DashboardCacheInvalidationListener
{
    public function __construct(
        private DashboardCacheService $cacheService,
        private LoggerInterface $logger
    ) {}

    #[AsEventListener(event: ShipmentStatusChangedEvent::class)]
    public function onShipmentStatusChanged(ShipmentStatusChangedEvent $event): void
    {
        try {
            $this->cacheService->invalidateShipmentCache($event->getCustomerId());

            $this->logger->info('Cache invalidated for shipment status change', [
                'customer_id' => $event->getCustomerId(),
                'shipment_id' => $event->getShipmentId(),
                'old_status' => $event->getOldStatus(),
                'new_status' => $event->getNewStatus()
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Failed to invalidate shipment cache', [
                'error' => $e->getMessage(),
                'customer_id' => $event->getCustomerId(),
                'event_type' => $event->getEventType()
            ]);
        }
    }

    #[AsEventListener(event: NewOrderCreatedEvent::class)]
    public function onNewOrderCreated(NewOrderCreatedEvent $event): void
    {
        try {
            // Invalidate both shipment and financial caches for new orders
            $this->cacheService->invalidateShipmentCache($event->getCustomerId());
            $this->cacheService->invalidateFinancialCache($event->getCustomerId());

            $this->logger->info('Cache invalidated for new order', [
                'customer_id' => $event->getCustomerId(),
                'order_id' => $event->getOrderId(),
                'order_number' => $event->getOrderNumber()
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Failed to invalidate order cache', [
                'error' => $e->getMessage(),
                'customer_id' => $event->getCustomerId(),
                'event_type' => $event->getEventType()
            ]);
        }
    }

    #[AsEventListener(event: PaymentProcessedEvent::class)]
    public function onPaymentProcessed(PaymentProcessedEvent $event): void
    {
        try {
            $this->cacheService->invalidateFinancialCache($event->getCustomerId());

            $this->logger->info('Cache invalidated for payment processed', [
                'customer_id' => $event->getCustomerId(),
                'payment_id' => $event->getEventData()['payment_id'],
                'amount' => $event->getEventData()['amount']
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Failed to invalidate payment cache', [
                'error' => $e->getMessage(),
                'customer_id' => $event->getCustomerId(),
                'event_type' => $event->getEventType()
            ]);
        }
    }

    #[AsEventListener(event: NotificationCreatedEvent::class)]
    public function onNotificationCreated(NotificationCreatedEvent $event): void
    {
        try {
            $this->cacheService->invalidateNotificationCache($event->getCustomerId());

            $this->logger->info('Cache invalidated for new notification', [
                'customer_id' => $event->getCustomerId(),
                'notification_id' => $event->getEventData()['notification_id'],
                'type' => $event->getEventData()['type']
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Failed to invalidate notification cache', [
                'error' => $e->getMessage(),
                'customer_id' => $event->getCustomerId(),
                'event_type' => $event->getEventType()
            ]);
        }
    }

    #[AsEventListener(event: DashboardEvent::class)]
    public function onGenericDashboardEvent(DashboardEvent $event): void
    {
        // Fallback for any dashboard event that might need full cache invalidation
        try {
            $this->logger->debug('Generic dashboard event received', [
                'customer_id' => $event->getCustomerId(),
                'event_type' => $event->getEventType(),
                'event_data' => $event->getEventData()
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Failed to process generic dashboard event', [
                'error' => $e->getMessage(),
                'customer_id' => $event->getCustomerId(),
                'event_type' => $event->getEventType()
            ]);
        }
    }
}