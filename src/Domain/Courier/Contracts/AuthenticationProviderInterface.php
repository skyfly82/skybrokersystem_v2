<?php

declare(strict_types=1);

namespace App\Domain\Courier\Contracts;

use App\Domain\Courier\DTO\AuthenticationCredentialsDTO;
use App\Domain\Courier\DTO\AuthenticationTokenDTO;
use App\Domain\Courier\Exception\AuthenticationException;

/**
 * Authentication provider interface for different courier auth methods
 * Migrated from CakePHP authentication patterns to modern implementation
 */
interface AuthenticationProviderInterface
{
    /**
     * Authenticate and get access token
     *
     * @throws AuthenticationException
     */
    public function authenticate(AuthenticationCredentialsDTO $credentials): AuthenticationTokenDTO;

    /**
     * Refresh an existing token
     *
     * @throws AuthenticationException
     */
    public function refreshToken(AuthenticationTokenDTO $token): AuthenticationTokenDTO;

    /**
     * Validate if token is still valid
     */
    public function validateToken(AuthenticationTokenDTO $token): bool;

    /**
     * Revoke/invalidate a token
     *
     * @throws AuthenticationException
     */
    public function revokeToken(AuthenticationTokenDTO $token): bool;

    /**
     * Get authentication method type
     */
    public function getAuthenticationType(): string;

    /**
     * Get token from cache or authenticate
     */
    public function getValidToken(AuthenticationCredentialsDTO $credentials): AuthenticationTokenDTO;
}