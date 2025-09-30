<?php

declare(strict_types=1);

namespace App\Domain\Courier\Enum;

/**
 * Supported authentication types for courier APIs
 * Migrated from CakePHP constants with modern PHP 8.4 enum features
 */
enum AuthenticationType: string
{
    case OAUTH2_CLIENT_CREDENTIALS = 'oauth2_client_credentials';
    case OAUTH2_PASSWORD = 'oauth2_password';
    case OAUTH2_AUTHORIZATION_CODE = 'oauth2_authorization_code';
    case BASIC_AUTH = 'basic_auth';
    case API_KEY = 'api_key';
    case BEARER_TOKEN = 'bearer_token';
    case CERTIFICATE = 'certificate';
    case HMAC_SIGNATURE = 'hmac_signature';
    case CUSTOM = 'custom';

    /**
     * Get human-readable description
     */
    public function getDescription(): string
    {
        return match($this) {
            self::OAUTH2_CLIENT_CREDENTIALS => 'OAuth 2.0 Client Credentials',
            self::OAUTH2_PASSWORD => 'OAuth 2.0 Resource Owner Password',
            self::OAUTH2_AUTHORIZATION_CODE => 'OAuth 2.0 Authorization Code',
            self::BASIC_AUTH => 'HTTP Basic Authentication',
            self::API_KEY => 'API Key Authentication',
            self::BEARER_TOKEN => 'Bearer Token Authentication',
            self::CERTIFICATE => 'SSL Certificate Authentication',
            self::HMAC_SIGNATURE => 'HMAC Signature Authentication',
            self::CUSTOM => 'Custom Authentication Method',
        };
    }

    /**
     * Check if auth type requires token refresh
     */
    public function requiresTokenRefresh(): bool
    {
        return match($this) {
            self::OAUTH2_CLIENT_CREDENTIALS,
            self::OAUTH2_PASSWORD,
            self::OAUTH2_AUTHORIZATION_CODE => true,
            default => false,
        };
    }

    /**
     * Check if auth type supports token caching
     */
    public function supportsTokenCaching(): bool
    {
        return match($this) {
            self::OAUTH2_CLIENT_CREDENTIALS,
            self::OAUTH2_PASSWORD,
            self::OAUTH2_AUTHORIZATION_CODE,
            self::BEARER_TOKEN => true,
            default => false,
        };
    }

    /**
     * Get typical token expiry time in seconds
     */
    public function getTypicalTokenExpiry(): int
    {
        return match($this) {
            self::OAUTH2_CLIENT_CREDENTIALS => 3600, // 1 hour
            self::OAUTH2_PASSWORD => 3600, // 1 hour
            self::OAUTH2_AUTHORIZATION_CODE => 7200, // 2 hours
            self::BEARER_TOKEN => 3600, // 1 hour
            default => 0, // No expiry
        };
    }

    /**
     * Check if auth type requires HTTPS
     */
    public function requiresHttps(): bool
    {
        return match($this) {
            self::OAUTH2_CLIENT_CREDENTIALS,
            self::OAUTH2_PASSWORD,
            self::OAUTH2_AUTHORIZATION_CODE => true,
            self::BASIC_AUTH => true, // Should always use HTTPS
            self::CERTIFICATE => true,
            default => false,
        };
    }

    /**
     * Get security level (1-5, higher is more secure)
     */
    public function getSecurityLevel(): int
    {
        return match($this) {
            self::CERTIFICATE => 5,
            self::OAUTH2_CLIENT_CREDENTIALS => 4,
            self::OAUTH2_AUTHORIZATION_CODE => 4,
            self::HMAC_SIGNATURE => 4,
            self::OAUTH2_PASSWORD => 3,
            self::BEARER_TOKEN => 3,
            self::BASIC_AUTH => 2,
            self::API_KEY => 2,
            self::CUSTOM => 1,
        };
    }

    /**
     * Get common HTTP header name for this auth type
     */
    public function getHeaderName(): ?string
    {
        return match($this) {
            self::OAUTH2_CLIENT_CREDENTIALS,
            self::OAUTH2_PASSWORD,
            self::OAUTH2_AUTHORIZATION_CODE,
            self::BEARER_TOKEN => 'Authorization',
            self::API_KEY => 'X-API-Key',
            self::BASIC_AUTH => 'Authorization',
            self::HMAC_SIGNATURE => 'X-Signature',
            default => null,
        };
    }

    /**
     * Get auth header prefix
     */
    public function getHeaderPrefix(): ?string
    {
        return match($this) {
            self::OAUTH2_CLIENT_CREDENTIALS,
            self::OAUTH2_PASSWORD,
            self::OAUTH2_AUTHORIZATION_CODE,
            self::BEARER_TOKEN => 'Bearer',
            self::BASIC_AUTH => 'Basic',
            default => null,
        };
    }
}