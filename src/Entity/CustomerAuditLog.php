<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CustomerAuditLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CustomerAuditLogRepository::class)]
#[ORM\Table(name: 'customer_audit_log')]
#[ORM\Index(columns: ['customer_id'], name: 'idx_customer_audit_customer')]
#[ORM\Index(columns: ['event_type'], name: 'idx_customer_audit_event_type')]
#[ORM\Index(columns: ['created_at'], name: 'idx_customer_audit_created_at')]
class CustomerAuditLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Customer $customer = null;

    #[ORM\Column(length: 50)]
    private ?string $eventType = null;

    #[ORM\Column(length: 255)]
    private ?string $eventDescription = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $eventData = null;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(length: 20)]
    private ?string $status = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $oldData = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $newData = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->status = 'success';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): static
    {
        $this->customer = $customer;
        return $this;
    }

    public function getEventType(): ?string
    {
        return $this->eventType;
    }

    public function setEventType(string $eventType): static
    {
        $this->eventType = $eventType;
        return $this;
    }

    public function getEventDescription(): ?string
    {
        return $this->eventDescription;
    }

    public function setEventDescription(string $eventDescription): static
    {
        $this->eventDescription = $eventDescription;
        return $this;
    }

    public function getEventData(): ?array
    {
        return $this->eventData;
    }

    public function setEventData(?array $eventData): static
    {
        $this->eventData = $eventData;
        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): static
    {
        $this->ipAddress = $ipAddress;
        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = $userAgent;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getOldData(): ?array
    {
        return $this->oldData;
    }

    public function setOldData(?array $oldData): static
    {
        $this->oldData = $oldData;
        return $this;
    }

    public function getNewData(): ?array
    {
        return $this->newData;
    }

    public function setNewData(?array $newData): static
    {
        $this->newData = $newData;
        return $this;
    }

    /**
     * Get event type display name
     */
    public function getEventTypeDisplayName(): string
    {
        return match ($this->eventType) {
            'login_success' => 'Udane logowanie',
            'login_failed' => 'Nieudane logowanie',
            'password_change' => 'Zmiana hasła',
            'email_change' => 'Zmiana adresu email',
            'company_address_change' => 'Zmiana adresu firmy',
            'contact_email_change' => 'Zmiana email kontaktowego',
            'bank_account_change' => 'Zmiana rachunku bankowego',
            'cod_settings_change' => 'Zmiana ustawień pobrania',
            'profile_update' => 'Aktualizacja profilu',
            'account_settings_change' => 'Zmiana ustawień konta',
            'shipping_address_add' => 'Dodanie adresu wysyłki',
            'shipping_address_edit' => 'Edycja adresu wysyłki',
            'shipping_address_delete' => 'Usunięcie adresu wysyłki',
            'notification_settings_change' => 'Zmiana ustawień powiadomień',
            default => $this->eventType,
        };
    }

    /**
     * Get status badge class for display
     */
    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            'success' => 'bg-green-100 text-green-800',
            'failed' => 'bg-red-100 text-red-800',
            'warning' => 'bg-yellow-100 text-yellow-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }

    /**
     * Get status display name
     */
    public function getStatusDisplayName(): string
    {
        return match ($this->status) {
            'success' => 'Sukces',
            'failed' => 'Błąd',
            'warning' => 'Ostrzeżenie',
            default => $this->status,
        };
    }
}