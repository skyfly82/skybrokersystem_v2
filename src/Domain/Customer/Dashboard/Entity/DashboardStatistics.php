<?php

declare(strict_types=1);

namespace App\Domain\Customer\Dashboard\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'v2_customer_dashboard_statistics')]
#[ORM\Index(columns: ['customer_id'], name: 'idx_dashboard_customer')]
#[ORM\Index(columns: ['period_start', 'period_end'], name: 'idx_dashboard_period')]
class DashboardStatistics
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::INTEGER)]
    private int $customerId;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $periodStart;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $periodEnd;

    #[ORM\Column(type: Types::INTEGER)]
    private int $totalShipments = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $completedShipments = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $pendingShipments = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $canceledShipments = 0;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalValue = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalShippingCost = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private string $avgDeliveryTime = '0.00'; // in days

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private string $successRate = '0.00'; // percentage

    #[ORM\Column(type: Types::JSON)]
    private array $courierBreakdown = [];

    #[ORM\Column(type: Types::JSON)]
    private array $monthlyTrend = [];

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $calculatedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->calculatedAt = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    public function setCustomerId(int $customerId): self
    {
        $this->customerId = $customerId;
        return $this;
    }

    public function getPeriodStart(): \DateTimeImmutable
    {
        return $this->periodStart;
    }

    public function setPeriodStart(\DateTimeImmutable $periodStart): self
    {
        $this->periodStart = $periodStart;
        return $this;
    }

    public function getPeriodEnd(): \DateTimeImmutable
    {
        return $this->periodEnd;
    }

    public function setPeriodEnd(\DateTimeImmutable $periodEnd): self
    {
        $this->periodEnd = $periodEnd;
        return $this;
    }

    public function getTotalShipments(): int
    {
        return $this->totalShipments;
    }

    public function setTotalShipments(int $totalShipments): self
    {
        $this->totalShipments = $totalShipments;
        return $this;
    }

    public function getCompletedShipments(): int
    {
        return $this->completedShipments;
    }

    public function setCompletedShipments(int $completedShipments): self
    {
        $this->completedShipments = $completedShipments;
        return $this;
    }

    public function getPendingShipments(): int
    {
        return $this->pendingShipments;
    }

    public function setPendingShipments(int $pendingShipments): self
    {
        $this->pendingShipments = $pendingShipments;
        return $this;
    }

    public function getCanceledShipments(): int
    {
        return $this->canceledShipments;
    }

    public function setCanceledShipments(int $canceledShipments): self
    {
        $this->canceledShipments = $canceledShipments;
        return $this;
    }

    public function getTotalValue(): string
    {
        return $this->totalValue;
    }

    public function setTotalValue(string $totalValue): self
    {
        $this->totalValue = $totalValue;
        return $this;
    }

    public function getTotalShippingCost(): string
    {
        return $this->totalShippingCost;
    }

    public function setTotalShippingCost(string $totalShippingCost): self
    {
        $this->totalShippingCost = $totalShippingCost;
        return $this;
    }

    public function getAvgDeliveryTime(): string
    {
        return $this->avgDeliveryTime;
    }

    public function setAvgDeliveryTime(string $avgDeliveryTime): self
    {
        $this->avgDeliveryTime = $avgDeliveryTime;
        return $this;
    }

    public function getSuccessRate(): string
    {
        return $this->successRate;
    }

    public function setSuccessRate(string $successRate): self
    {
        $this->successRate = $successRate;
        return $this;
    }

    public function getCourierBreakdown(): array
    {
        return $this->courierBreakdown;
    }

    public function setCourierBreakdown(array $courierBreakdown): self
    {
        $this->courierBreakdown = $courierBreakdown;
        return $this;
    }

    public function getMonthlyTrend(): array
    {
        return $this->monthlyTrend;
    }

    public function setMonthlyTrend(array $monthlyTrend): self
    {
        $this->monthlyTrend = $monthlyTrend;
        return $this;
    }

    public function getCalculatedAt(): \DateTimeImmutable
    {
        return $this->calculatedAt;
    }

    public function setCalculatedAt(\DateTimeImmutable $calculatedAt): self
    {
        $this->calculatedAt = $calculatedAt;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}