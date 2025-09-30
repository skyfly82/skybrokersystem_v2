<?php

declare(strict_types=1);

namespace App\Domain\Courier\DTO;

use App\Domain\Courier\Enum\AuthenticationType;

/**
 * Authentication token DTO with comprehensive token management
 * Migrated from CakePHP array structures to type-safe DTO
 */
readonly class AuthenticationTokenDTO
{
    public function __construct(
        public string $accessToken,
        public AuthenticationType $type,
        public \DateTimeInterface $expiresAt,
        public ?string $refreshToken = null,
        public ?string $tokenType = 'Bearer',
        public ?array $scopes = null,
        public ?string $clientId = null,
        public ?\DateTimeInterface $issuedAt = null,
        public ?array $metadata = null,
    ) {}

    /**
     * Create from OAuth 2.0 response
     */
    public static function fromOAuth2Response(array $response, ?string $clientId = null): self
    {
        $expiresIn = (int) ($response['expires_in'] ?? 3600);
        $expiresAt = new \DateTimeImmutable("+{$expiresIn} seconds");

        return new self(
            accessToken: $response['access_token'],
            type: AuthenticationType::OAUTH2_CLIENT_CREDENTIALS,
            expiresAt: $expiresAt,
            refreshToken: $response['refresh_token'] ?? null,
            tokenType: $response['token_type'] ?? 'Bearer',
            scopes: isset($response['scope']) ? explode(' ', $response['scope']) : null,
            clientId: $clientId,
            issuedAt: new \DateTimeImmutable(),
            metadata: $response
        );
    }

    /**
     * Create from API key
     */
    public static function fromApiKey(string $apiKey): self
    {
        return new self(
            accessToken: $apiKey,
            type: AuthenticationType::API_KEY,
            expiresAt: new \DateTimeImmutable('+10 years'), // API keys typically don't expire
            tokenType: 'ApiKey',
            issuedAt: new \DateTimeImmutable(),
        );
    }

    /**
     * Create from bearer token
     */
    public static function fromBearerToken(string $token, int $expiresIn = 3600): self
    {
        return new self(
            accessToken: $token,
            type: AuthenticationType::BEARER_TOKEN,
            expiresAt: new \DateTimeImmutable("+{$expiresIn} seconds"),
            tokenType: 'Bearer',
            issuedAt: new \DateTimeImmutable(),
        );
    }

    /**
     * Create from cached data
     */
    public static function fromCachedData(array $data): self
    {
        return new self(
            accessToken: $data['access_token'],
            type: AuthenticationType::from($data['type']),
            expiresAt: new \DateTimeImmutable($data['expires_at']),
            refreshToken: $data['refresh_token'] ?? null,
            tokenType: $data['token_type'] ?? 'Bearer',
            scopes: $data['scopes'] ?? null,
            clientId: $data['client_id'] ?? null,
            issuedAt: isset($data['issued_at']) ? new \DateTimeImmutable($data['issued_at']) : null,
            metadata: $data['metadata'] ?? null,
        );
    }

    /**
     * Check if token is expired
     */
    public function isExpired(\DateTimeInterface $now = null): bool
    {
        $now = $now ?? new \DateTimeImmutable();
        return $now >= $this->expiresAt;
    }

    /**
     * Check if token expires soon (within buffer time)
     */
    public function expiresSoon(int $bufferSeconds = 300): bool
    {
        $bufferTime = new \DateTimeImmutable("+{$bufferSeconds} seconds");
        return $bufferTime >= $this->expiresAt;
    }

    /**
     * Check if token needs refresh
     */
    public function needsRefresh(int $bufferSeconds = 300): bool
    {
        return $this->type->requiresTokenRefresh() &&
               $this->hasRefreshToken() &&
               $this->expiresSoon($bufferSeconds);
    }

    /**
     * Check if token has refresh capability
     */
    public function hasRefreshToken(): bool
    {
        return !empty($this->refreshToken);
    }

    /**
     * Get time until expiration in seconds
     */
    public function getTimeToExpiry(\DateTimeInterface $now = null): int
    {
        $now = $now ?? new \DateTimeImmutable();
        $diff = $this->expiresAt->getTimestamp() - $now->getTimestamp();
        return max(0, $diff);
    }

    /**
     * Get authorization header value
     */
    public function getAuthorizationHeader(): string
    {
        $prefix = $this->type->getHeaderPrefix() ?? $this->tokenType;
        return "{$prefix} {$this->accessToken}";
    }

    /**
     * Get HTTP headers for API requests
     */
    public function getHttpHeaders(): array
    {
        $headers = [];

        $headerName = $this->type->getHeaderName();
        if ($headerName) {
            $headers[$headerName] = $this->getAuthorizationHeader();
        }

        return $headers;
    }

    /**
     * Convert to array for caching
     */
    public function toCacheData(): array
    {
        return [
            'access_token' => $this->accessToken,
            'type' => $this->type->value,
            'expires_at' => $this->expiresAt->format('c'),
            'refresh_token' => $this->refreshToken,
            'token_type' => $this->tokenType,
            'scopes' => $this->scopes,
            'client_id' => $this->clientId,
            'issued_at' => $this->issuedAt?->format('c'),
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Get masked token for logging (security-safe)
     */
    public function getMaskedToken(): string
    {
        if (strlen($this->accessToken) <= 8) {
            return str_repeat('*', strlen($this->accessToken));
        }

        $start = substr($this->accessToken, 0, 4);
        $end = substr($this->accessToken, -4);
        $middle = str_repeat('*', strlen($this->accessToken) - 8);

        return $start . $middle . $end;
    }

    /**
     * Get token info for logging
     */
    public function getLogInfo(): array
    {
        return [
            'type' => $this->type->value,
            'token_type' => $this->tokenType,
            'expires_at' => $this->expiresAt->format('c'),
            'has_refresh_token' => $this->hasRefreshToken(),
            'scopes' => $this->scopes,
            'client_id' => $this->clientId,
            'time_to_expiry' => $this->getTimeToExpiry(),
            'masked_token' => $this->getMaskedToken(),
        ];
    }

    /**
     * Create a refreshed version of this token
     */
    public function withNewAccessToken(string $newAccessToken, int $expiresIn): self
    {
        return new self(
            accessToken: $newAccessToken,
            type: $this->type,
            expiresAt: new \DateTimeImmutable("+{$expiresIn} seconds"),
            refreshToken: $this->refreshToken,
            tokenType: $this->tokenType,
            scopes: $this->scopes,
            clientId: $this->clientId,
            issuedAt: new \DateTimeImmutable(),
            metadata: $this->metadata,
        );
    }

    /**
     * Validate token structure
     */
    public function validate(): array
    {
        $errors = [];

        if (empty($this->accessToken)) {
            $errors[] = 'Access token is required';
        }

        if ($this->isExpired()) {
            $errors[] = 'Token has already expired';
        }

        if ($this->type->requiresTokenRefresh() && empty($this->refreshToken)) {
            $errors[] = 'Refresh token is required for this authentication type';
        }

        return $errors;
    }
}