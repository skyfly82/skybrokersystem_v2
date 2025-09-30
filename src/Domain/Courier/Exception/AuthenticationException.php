<?php

declare(strict_types=1);

namespace App\Domain\Courier\Exception;

/**
 * Exception thrown when courier authentication fails
 * Migrated from CakePHP auth patterns with modern error handling
 */
class AuthenticationException extends CourierIntegrationException
{
    public const CODE_INVALID_CREDENTIALS = 2001;
    public const CODE_TOKEN_EXPIRED = 2002;
    public const CODE_INVALID_TOKEN = 2003;
    public const CODE_INSUFFICIENT_PERMISSIONS = 2004;
    public const CODE_RATE_LIMIT_EXCEEDED = 2005;
    public const CODE_ACCOUNT_SUSPENDED = 2006;
    public const CODE_CERTIFICATE_ERROR = 2007;
    public const CODE_OAUTH_ERROR = 2008;
    public const CODE_API_KEY_INVALID = 2009;
    public const CODE_REFRESH_TOKEN_EXPIRED = 2010;

    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        private ?string $authenticationType = null,
        private ?string $clientId = null,
        private ?array $context = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Create exception for invalid credentials
     */
    public static function invalidCredentials(string $authenticationType, ?string $clientId = null): self
    {
        return new self(
            message: "Invalid credentials for {$authenticationType}",
            code: self::CODE_INVALID_CREDENTIALS,
            authenticationType: $authenticationType,
            clientId: $clientId,
            context: [
                'auth_type' => $authenticationType,
                'client_id' => $clientId
            ]
        );
    }

    /**
     * Create exception for expired token
     */
    public static function tokenExpired(string $tokenType = 'access_token', ?string $clientId = null): self
    {
        return new self(
            message: "Authentication token expired ({$tokenType})",
            code: self::CODE_TOKEN_EXPIRED,
            clientId: $clientId,
            context: [
                'token_type' => $tokenType,
                'client_id' => $clientId
            ]
        );
    }

    /**
     * Create exception for invalid token
     */
    public static function invalidToken(string $reason = 'Token is invalid'): self
    {
        return new self(
            message: "Invalid authentication token: {$reason}",
            code: self::CODE_INVALID_TOKEN,
            context: ['reason' => $reason]
        );
    }

    /**
     * Create exception for insufficient permissions
     */
    public static function insufficientPermissions(array $requiredPermissions, array $currentPermissions = []): self
    {
        $required = implode(', ', $requiredPermissions);
        $current = implode(', ', $currentPermissions);

        return new self(
            message: "Insufficient permissions. Required: [{$required}], Current: [{$current}]",
            code: self::CODE_INSUFFICIENT_PERMISSIONS,
            context: [
                'required_permissions' => $requiredPermissions,
                'current_permissions' => $currentPermissions
            ]
        );
    }

    /**
     * Create exception for rate limit exceeded
     */
    public static function rateLimitExceeded(int $retryAfter = 0): self
    {
        $message = 'API rate limit exceeded';
        if ($retryAfter > 0) {
            $message .= ". Retry after {$retryAfter} seconds";
        }

        return new self(
            message: $message,
            code: self::CODE_RATE_LIMIT_EXCEEDED,
            context: ['retry_after' => $retryAfter]
        );
    }

    /**
     * Create exception for suspended account
     */
    public static function accountSuspended(string $reason = 'Account has been suspended'): self
    {
        return new self(
            message: "Account suspended: {$reason}",
            code: self::CODE_ACCOUNT_SUSPENDED,
            context: ['suspension_reason' => $reason]
        );
    }

    /**
     * Create exception for certificate error
     */
    public static function certificateError(string $certificatePath, string $error): self
    {
        return new self(
            message: "Certificate error for '{$certificatePath}': {$error}",
            code: self::CODE_CERTIFICATE_ERROR,
            context: [
                'certificate_path' => $certificatePath,
                'certificate_error' => $error
            ]
        );
    }

    /**
     * Create exception for OAuth error
     */
    public static function oauthError(string $errorCode, string $errorDescription = ''): self
    {
        $message = "OAuth error: {$errorCode}";
        if ($errorDescription) {
            $message .= " - {$errorDescription}";
        }

        return new self(
            message: $message,
            code: self::CODE_OAUTH_ERROR,
            context: [
                'oauth_error' => $errorCode,
                'oauth_error_description' => $errorDescription
            ]
        );
    }

    /**
     * Create exception for invalid API key
     */
    public static function invalidApiKey(string $keyHint = ''): self
    {
        $message = 'Invalid API key';
        if ($keyHint) {
            $message .= " (ending in {$keyHint})";
        }

        return new self(
            message: $message,
            code: self::CODE_API_KEY_INVALID,
            context: ['api_key_hint' => $keyHint]
        );
    }

    /**
     * Create exception for expired refresh token
     */
    public static function refreshTokenExpired(?string $clientId = null): self
    {
        return new self(
            message: 'Refresh token has expired',
            code: self::CODE_REFRESH_TOKEN_EXPIRED,
            clientId: $clientId,
            context: ['client_id' => $clientId]
        );
    }

    /**
     * Get authentication type
     */
    public function getAuthenticationType(): ?string
    {
        return $this->authenticationType;
    }

    /**
     * Get client ID
     */
    public function getClientId(): ?string
    {
        return $this->clientId;
    }

    /**
     * Get additional context
     */
    public function getContext(): ?array
    {
        return $this->context;
    }

    /**
     * Get retry after seconds (for rate limiting)
     */
    public function getRetryAfter(): int
    {
        return $this->context['retry_after'] ?? 0;
    }

    /**
     * Check if error is recoverable
     */
    public function isRecoverable(): bool
    {
        return match($this->getCode()) {
            self::CODE_TOKEN_EXPIRED => true,
            self::CODE_RATE_LIMIT_EXCEEDED => true,
            self::CODE_REFRESH_TOKEN_EXPIRED => true,
            default => false,
        };
    }

    /**
     * Check if authentication should be retried
     */
    public function shouldRetryAuth(): bool
    {
        return match($this->getCode()) {
            self::CODE_TOKEN_EXPIRED => true,
            self::CODE_INVALID_TOKEN => true,
            self::CODE_REFRESH_TOKEN_EXPIRED => true,
            default => false,
        };
    }

    /**
     * Get suggested action for the error
     */
    public function getSuggestedAction(): string
    {
        return match($this->getCode()) {
            self::CODE_INVALID_CREDENTIALS => 'Check username/password or API credentials',
            self::CODE_TOKEN_EXPIRED => 'Refresh the authentication token',
            self::CODE_INVALID_TOKEN => 'Re-authenticate with fresh credentials',
            self::CODE_INSUFFICIENT_PERMISSIONS => 'Contact administrator for required permissions',
            self::CODE_RATE_LIMIT_EXCEEDED => 'Wait and retry, or implement exponential backoff',
            self::CODE_ACCOUNT_SUSPENDED => 'Contact courier support to resolve suspension',
            self::CODE_CERTIFICATE_ERROR => 'Check certificate file and password',
            self::CODE_OAUTH_ERROR => 'Review OAuth configuration and scopes',
            self::CODE_API_KEY_INVALID => 'Generate a new API key',
            self::CODE_REFRESH_TOKEN_EXPIRED => 'Re-authenticate with username/password',
            default => 'Contact support for assistance',
        };
    }

    /**
     * Get error details for logging
     */
    public function getErrorDetails(): array
    {
        return [
            'exception_type' => 'AuthenticationException',
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
            'authentication_type' => $this->authenticationType,
            'client_id' => $this->clientId,
            'context' => $this->context,
            'is_recoverable' => $this->isRecoverable(),
            'should_retry_auth' => $this->shouldRetryAuth(),
            'suggested_action' => $this->getSuggestedAction(),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
        ];
    }
}