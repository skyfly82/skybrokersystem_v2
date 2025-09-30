<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CourierConfigurationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Entity for storing courier-specific configurations
 */
#[ORM\Entity(repositoryClass: CourierConfigurationRepository::class)]
#[ORM\Table(name: 'v2_courier_configurations')]
#[ORM\Index(columns: ['courier_code'], name: 'idx_courier_code')]
#[ORM\Index(columns: ['is_active'], name: 'idx_is_active')]
#[ORM\UniqueConstraint(name: 'unique_courier_env', columns: ['courier_code', 'environment'])]
class CourierConfiguration
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Choice(choices: [
        'inpost', 'dhl', 'ups', 'dpd', 'fedex', 'gls', 'poczta_polska',
        'meest', 'ambro', 'pwr', 'k_ex', 'tnt', 'hermes', 'mondial_relay',
        'raben', 'schenker', 'dsv', 'orlen_paczka', 'pocztex'
    ])]
    private string $courierCode;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Choice(choices: ['sandbox', 'production'])]
    private string $environment = 'sandbox';

    #[ORM\Column(type: Types::JSON)]
    #[Assert\NotNull]
    private array $apiCredentials = [];

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $settings = null;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column]
    private bool $isSandbox = true;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\Range(min: 5, max: 300)]
    private int $timeoutSeconds = 30;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\Range(min: 1, max: 10)]
    private int $retryAttempts = 3;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\Range(min: 1, max: 1000)]
    private int $rateLimitPerHour = 100;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastUsedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->apiCredentials = [];
        $this->settings = [];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCourierCode(): string
    {
        return $this->courierCode;
    }

    public function setCourierCode(string $courierCode): static
    {
        $this->courierCode = $courierCode;
        $this->markAsUpdated();
        return $this;
    }

    public function getEnvironment(): string
    {
        return $this->environment;
    }

    public function setEnvironment(string $environment): static
    {
        $this->environment = $environment;
        $this->markAsUpdated();
        return $this;
    }

    public function getApiCredentials(): array
    {
        return $this->apiCredentials;
    }

    public function setApiCredentials(array $apiCredentials): static
    {
        $this->apiCredentials = $apiCredentials;
        $this->markAsUpdated();
        return $this;
    }

    public function getApiCredential(string $key): ?string
    {
        return $this->apiCredentials[$key] ?? null;
    }

    public function setApiCredential(string $key, string $value): static
    {
        $this->apiCredentials[$key] = $value;
        $this->markAsUpdated();
        return $this;
    }

    public function getSettings(): ?array
    {
        return $this->settings;
    }

    public function setSettings(?array $settings): static
    {
        $this->settings = $settings;
        $this->markAsUpdated();
        return $this;
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        return $this->settings[$key] ?? $default;
    }

    public function setSetting(string $key, mixed $value): static
    {
        $this->settings = $this->settings ?? [];
        $this->settings[$key] = $value;
        $this->markAsUpdated();
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        $this->markAsUpdated();
        return $this;
    }

    public function isSandbox(): bool
    {
        return $this->isSandbox;
    }

    public function setIsSandbox(bool $isSandbox): static
    {
        $this->isSandbox = $isSandbox;
        $this->markAsUpdated();
        return $this;
    }

    public function getTimeoutSeconds(): int
    {
        return $this->timeoutSeconds;
    }

    public function setTimeoutSeconds(int $timeoutSeconds): static
    {
        $this->timeoutSeconds = $timeoutSeconds;
        $this->markAsUpdated();
        return $this;
    }

    public function getRetryAttempts(): int
    {
        return $this->retryAttempts;
    }

    public function setRetryAttempts(int $retryAttempts): static
    {
        $this->retryAttempts = $retryAttempts;
        $this->markAsUpdated();
        return $this;
    }

    public function getRateLimitPerHour(): int
    {
        return $this->rateLimitPerHour;
    }

    public function setRateLimitPerHour(int $rateLimitPerHour): static
    {
        $this->rateLimitPerHour = $rateLimitPerHour;
        $this->markAsUpdated();
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getLastUsedAt(): ?\DateTimeImmutable
    {
        return $this->lastUsedAt;
    }

    public function markAsUsed(): static
    {
        $this->lastUsedAt = new \DateTimeImmutable();
        return $this;
    }

    public function isProduction(): bool
    {
        return $this->environment === 'production';
    }

    public function hasCredential(string $key): bool
    {
        return isset($this->apiCredentials[$key]) && !empty($this->apiCredentials[$key]);
    }

    public function isConfigured(): bool
    {
        return !empty($this->apiCredentials) && $this->isActive;
    }

    private function markAsUpdated(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return sprintf('%s (%s)', $this->courierCode, $this->environment);
    }
}