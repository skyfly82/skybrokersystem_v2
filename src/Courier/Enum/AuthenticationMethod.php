<?php

declare(strict_types=1);

namespace App\Courier\Enum;

/**
 * Authentication methods used by courier APIs
 */
enum AuthenticationMethod: string
{
    case API_KEY = 'api_key';
    case BASIC_AUTH = 'basic_auth';
    case OAUTH2 = 'oauth2';
    case BEARER_TOKEN = 'bearer_token';
    case SOAP_SESSION = 'soap_session';
    case CERTIFICATE = 'certificate';
    case CUSTOM = 'custom';

    /**
     * Get display name for the authentication method
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::API_KEY => 'API Key',
            self::BASIC_AUTH => 'Basic Authentication',
            self::OAUTH2 => 'OAuth 2.0',
            self::BEARER_TOKEN => 'Bearer Token',
            self::SOAP_SESSION => 'SOAP Session',
            self::CERTIFICATE => 'Client Certificate',
            self::CUSTOM => 'Custom Authentication',
        };
    }

    /**
     * Get description of the authentication method
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::API_KEY => 'Simple API key passed in header or query parameter',
            self::BASIC_AUTH => 'Username and password with Basic HTTP authentication',
            self::OAUTH2 => 'OAuth 2.0 flow with access tokens',
            self::BEARER_TOKEN => 'Pre-issued bearer token in Authorization header',
            self::SOAP_SESSION => 'SOAP-based session authentication',
            self::CERTIFICATE => 'Client SSL certificate authentication',
            self::CUSTOM => 'Custom proprietary authentication mechanism',
        };
    }

    /**
     * Check if authentication method requires token refresh
     */
    public function requiresTokenRefresh(): bool
    {
        return match ($this) {
            self::OAUTH2, self::BEARER_TOKEN, self::SOAP_SESSION => true,
            default => false,
        };
    }

    /**
     * Get typical token/session lifetime in seconds
     */
    public function getTypicalLifetime(): ?int
    {
        return match ($this) {
            self::OAUTH2 => 3600, // 1 hour
            self::BEARER_TOKEN => 7200, // 2 hours
            self::SOAP_SESSION => 1800, // 30 minutes
            default => null, // No expiration or not applicable
        };
    }

    /**
     * Get security level (1 = lowest, 5 = highest)
     */
    public function getSecurityLevel(): int
    {
        return match ($this) {
            self::API_KEY => 2,
            self::BASIC_AUTH => 2,
            self::BEARER_TOKEN => 3,
            self::SOAP_SESSION => 3,
            self::OAUTH2 => 4,
            self::CERTIFICATE => 5,
            self::CUSTOM => 3,
        };
    }

    /**
     * Check if method is suitable for production use
     */
    public function isProductionReady(): bool
    {
        return $this->getSecurityLevel() >= 3;
    }
}