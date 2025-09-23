<?php

declare(strict_types=1);

namespace App\Event;

use Symfony\Contracts\EventDispatcher\Event;

abstract class DashboardEvent extends Event
{
    public function __construct(
        protected int $customerId,
        protected \DateTimeImmutable $occurredAt = new \DateTimeImmutable()
    ) {}

    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    public function getOccurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    abstract public function getEventType(): string;
    abstract public function getEventData(): array;
}

class ShipmentStatusChangedEvent extends DashboardEvent
{
    public function __construct(
        int $customerId,
        private int $shipmentId,
        private string $oldStatus,
        private string $newStatus,
        private array $metadata = [],
        \DateTimeImmutable $occurredAt = new \DateTimeImmutable()
    ) {
        parent::__construct($customerId, $occurredAt);
    }

    public function getEventType(): string
    {
        return 'shipment.status_changed';
    }

    public function getEventData(): array
    {
        return [
            'shipment_id' => $this->shipmentId,
            'old_status' => $this->oldStatus,
            'new_status' => $this->newStatus,
            'metadata' => $this->metadata
        ];
    }

    public function getShipmentId(): int
    {
        return $this->shipmentId;
    }

    public function getOldStatus(): string
    {
        return $this->oldStatus;
    }

    public function getNewStatus(): string
    {
        return $this->newStatus;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }
}

class NewOrderCreatedEvent extends DashboardEvent
{
    public function __construct(
        int $customerId,
        private int $orderId,
        private string $orderNumber,
        private float $totalAmount,
        private array $orderData = [],
        \DateTimeImmutable $occurredAt = new \DateTimeImmutable()
    ) {
        parent::__construct($customerId, $occurredAt);
    }

    public function getEventType(): string
    {
        return 'order.created';
    }

    public function getEventData(): array
    {
        return [
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
            'total_amount' => $this->totalAmount,
            'order_data' => $this->orderData
        ];
    }

    public function getOrderId(): int
    {
        return $this->orderId;
    }

    public function getOrderNumber(): string
    {
        return $this->orderNumber;
    }

    public function getTotalAmount(): float
    {
        return $this->totalAmount;
    }
}

class PaymentProcessedEvent extends DashboardEvent
{
    public function __construct(
        int $customerId,
        private int $paymentId,
        private float $amount,
        private string $status,
        private array $paymentData = [],
        \DateTimeImmutable $occurredAt = new \DateTimeImmutable()
    ) {
        parent::__construct($customerId, $occurredAt);
    }

    public function getEventType(): string
    {
        return 'payment.processed';
    }

    public function getEventData(): array
    {
        return [
            'payment_id' => $this->paymentId,
            'amount' => $this->amount,
            'status' => $this->status,
            'payment_data' => $this->paymentData
        ];
    }
}

class NotificationCreatedEvent extends DashboardEvent
{
    public function __construct(
        int $customerId,
        private int $notificationId,
        private string $type,
        private string $title,
        private string $message,
        private array $actionData = [],
        \DateTimeImmutable $occurredAt = new \DateTimeImmutable()
    ) {
        parent::__construct($customerId, $occurredAt);
    }

    public function getEventType(): string
    {
        return 'notification.created';
    }

    public function getEventData(): array
    {
        return [
            'notification_id' => $this->notificationId,
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'action_data' => $this->actionData
        ];
    }
}