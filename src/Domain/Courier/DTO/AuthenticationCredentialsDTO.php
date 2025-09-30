<?php

declare(strict_types=1);

namespace App\Domain\Courier\DTO;

use App\Domain\Courier\Enum\AuthenticationType;

/**
 * Authentication credentials DTO supporting multiple auth methods
 * Migrated from CakePHP array structures to type-safe DTO
 */
readonly class AuthenticationCredentialsDTO
{
    public function __construct(
        public AuthenticationType $type,
        public ?string $clientId = null,
        public ?string $clientSecret = null,
        public ?string $username = null,
        public ?string $password = null,
        public ?string $apiKey = null,
        public ?string $certificatePath = null,
        public ?string $certificatePassword = null,
        public ?string $baseUrl = null,
        public ?array $customHeaders = null,
        public ?array $additionalParams = null,
        public bool $sandbox = false,
    ) {}

    /**
     * Create OAuth 2.0 client credentials
     */
    public static function createOAuth2ClientCredentials(
        string $clientId,
        string $clientSecret,
        string $baseUrl,
        bool $sandbox = false,
        ?array $additionalParams = null
    ): self {
        return new self(
            type: AuthenticationType::OAUTH2_CLIENT_CREDENTIALS,
            clientId: $clientId,
            clientSecret: $clientSecret,
            baseUrl: $baseUrl,
            sandbox: $sandbox,
            additionalParams: $additionalParams
        );
    }

    /**
     * Create OAuth 2.0 password grant
     */
    public static function createOAuth2Password(
        string $clientId,
        string $clientSecret,
        string $username,
        string $password,
        string $baseUrl,
        bool $sandbox = false
    ): self {
        return new self(
            type: AuthenticationType::OAUTH2_PASSWORD,
            clientId: $clientId,
            clientSecret: $clientSecret,
            username: $username,
            password: $password,
            baseUrl: $baseUrl,
            sandbox: $sandbox
        );
    }

    /**
     * Create Basic Auth credentials
     */
    public static function createBasicAuth(
        string $username,
        string $password,
        string $baseUrl,
        bool $sandbox = false
    ): self {
        return new self(
            type: AuthenticationType::BASIC_AUTH,
            username: $username,
            password: $password,
            baseUrl: $baseUrl,
            sandbox: $sandbox
        );
    }

    /**
     * Create API Key credentials
     */
    public static function createApiKey(
        string $apiKey,
        string $baseUrl,
        bool $sandbox = false,
        ?array $customHeaders = null
    ): self {
        return new self(
            type: AuthenticationType::API_KEY,
            apiKey: $apiKey,
            baseUrl: $baseUrl,
            sandbox: $sandbox,
            customHeaders: $customHeaders
        );
    }

    /**
     * Create certificate-based credentials
     */
    public static function createCertificate(
        string $certificatePath,
        string $certificatePassword,
        string $baseUrl,
        bool $sandbox = false
    ): self {
        return new self(
            type: AuthenticationType::CERTIFICATE,
            certificatePath: $certificatePath,
            certificatePassword: $certificatePassword,
            baseUrl: $baseUrl,
            sandbox: $sandbox
        );
    }

    /**
     * Create from environment variables
     */
    public static function fromEnvironment(string $prefix, AuthenticationType $type): self
    {
        $getEnv = fn(string $key) => $_ENV["{$prefix}_{$key}"] ?? null;

        return new self(
            type: $type,
            clientId: $getEnv('CLIENT_ID'),
            clientSecret: $getEnv('CLIENT_SECRET'),
            username: $getEnv('USERNAME'),
            password: $getEnv('PASSWORD'),
            apiKey: $getEnv('API_KEY'),
            certificatePath: $getEnv('CERTIFICATE_PATH'),
            certificatePassword: $getEnv('CERTIFICATE_PASSWORD'),
            baseUrl: $getEnv('BASE_URL'),
            sandbox: filter_var($getEnv('SANDBOX'), FILTER_VALIDATE_BOOLEAN),
        );
    }

    /**
     * Validate credentials for the auth type
     */
    public function validate(): array
    {
        $errors = [];

        if (empty($this->baseUrl)) {
            $errors[] = 'Base URL is required';
        }

        switch ($this->type) {
            case AuthenticationType::OAUTH2_CLIENT_CREDENTIALS:
                if (empty($this->clientId)) {
                    $errors[] = 'Client ID is required for OAuth 2.0 Client Credentials';
                }
                if (empty($this->clientSecret)) {
                    $errors[] = 'Client Secret is required for OAuth 2.0 Client Credentials';
                }
                break;

            case AuthenticationType::OAUTH2_PASSWORD:
                if (empty($this->clientId) || empty($this->clientSecret)) {
                    $errors[] = 'Client ID and Secret are required for OAuth 2.0 Password Grant';
                }
                if (empty($this->username) || empty($this->password)) {
                    $errors[] = 'Username and Password are required for OAuth 2.0 Password Grant';
                }
                break;

            case AuthenticationType::BASIC_AUTH:
                if (empty($this->username) || empty($this->password)) {
                    $errors[] = 'Username and Password are required for Basic Auth';
                }
                break;

            case AuthenticationType::API_KEY:
                if (empty($this->apiKey)) {
                    $errors[] = 'API Key is required';
                }
                break;

            case AuthenticationType::CERTIFICATE:
                if (empty($this->certificatePath)) {
                    $errors[] = 'Certificate path is required';
                }
                if (!file_exists($this->certificatePath)) {
                    $errors[] = 'Certificate file does not exist';
                }
                break;
        }

        return $errors;
    }

    /**
     * Get masked credentials for logging (security-safe)
     */
    public function toMaskedArray(): array
    {
        $mask = fn(?string $value) => $value ? str_repeat('*', min(8, strlen($value))) : null;

        return [
            'type' => $this->type->value,
            'client_id' => $this->clientId,
            'client_secret' => $mask($this->clientSecret),
            'username' => $this->username,
            'password' => $mask($this->password),
            'api_key' => $mask($this->apiKey),
            'certificate_path' => $this->certificatePath,
            'certificate_password' => $mask($this->certificatePassword),
            'base_url' => $this->baseUrl,
            'sandbox' => $this->sandbox,
        ];
    }

    /**
     * Get cache key for token storage
     */
    public function getCacheKey(): string
    {
        $parts = [
            $this->type->value,
            $this->clientId ?? $this->username ?? 'anonymous',
            $this->sandbox ? 'sandbox' : 'production',
        ];

        return 'auth_token_' . md5(implode('_', $parts));
    }

    /**
     * Check if credentials are for sandbox environment
     */
    public function isSandbox(): bool
    {
        return $this->sandbox || str_contains($this->baseUrl ?? '', 'sandbox') || str_contains($this->baseUrl ?? '', 'test');
    }

    /**
     * Get HTTP client options for this authentication type
     */
    public function getHttpClientOptions(): array
    {
        $options = [
            'base_uri' => $this->baseUrl,
            'timeout' => 30,
            'headers' => $this->customHeaders ?? [],
        ];

        switch ($this->type) {
            case AuthenticationType::BASIC_AUTH:
                $options['auth_basic'] = [$this->username, $this->password];
                break;

            case AuthenticationType::API_KEY:
                $options['headers']['X-API-Key'] = $this->apiKey;
                break;

            case AuthenticationType::CERTIFICATE:
                $options['local_cert'] = $this->certificatePath;
                if ($this->certificatePassword) {
                    $options['passphrase'] = $this->certificatePassword;
                }
                break;
        }

        return $options;
    }
}