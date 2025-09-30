<?php

declare(strict_types=1);

namespace App\Courier\Contracts;

use App\Courier\DTO\TrackingDto;

/**
 * Interface for handling courier webhooks/callbacks
 */
interface CourierWebhookInterface
{
    /**
     * Process webhook payload from courier service
     */
    public function processWebhook(array $payload, array $headers = []): ?TrackingDto;

    /**
     * Validate webhook signature/authentication
     */
    public function validateWebhookSignature(array $payload, array $headers): bool;

    /**
     * Get webhook endpoint URL for registration
     */
    public function getWebhookEndpointUrl(): string;

    /**
     * Get webhook configuration for courier service
     */
    public function getWebhookConfiguration(): array;

    /**
     * Register webhook with courier service
     */
    public function registerWebhook(): bool;

    /**
     * Unregister webhook from courier service
     */
    public function unregisterWebhook(): bool;
}