<?php

namespace App\Courier\InPost\Service;

use App\Courier\InPost\Client\InPostClient;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Domain\Courier\Exception\TrackingException;

class InPostTrackingService
{
    private InPostClient $client;

    public function __construct(InPostClient $client)
    {
        $this->client = $client;
    }

    /**
     * Track shipment with comprehensive details
     *
     * @throws TrackingException
     */
    public function trackShipment(string $trackingNumber): TrackingDetailsDTO
    {
        try {
            $response = $this->client->request('GET', "/v1/tracking/{$trackingNumber}");

            return $this->transformTrackingResponse($response);
        } catch (\Exception $e) {
            throw new TrackingException("Tracking failed: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Get tracking history for a shipment
     *
     * @throws TrackingException
     */
    public function getTrackingHistory(string $trackingNumber): array
    {
        try {
            $response = $this->client->request('GET', "/v1/tracking/{$trackingNumber}/history");

            return $this->transformTrackingHistoryResponse($response);
        } catch (\Exception $e) {
            throw new TrackingException("Tracking history retrieval failed: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Subscribe to webhook tracking updates
     */
    public function subscribeToTrackingUpdates(string $trackingNumber, string $webhookUrl): bool
    {
        try {
            $response = $this->client->request('POST', '/v1/tracking/webhooks', [
                'tracking_number' => $trackingNumber,
                'webhook_url' => $webhookUrl
            ]);

            return $response['status'] === 'subscribed';
        } catch (\Exception $e) {
            throw new TrackingException("Webhook subscription failed: " . $e->getMessage(), 0, $e);
        }
    }

    private function transformTrackingResponse(array $trackingData): TrackingDetailsDTO
    {
        return new TrackingDetailsDTO(
            trackingNumber: $trackingData['tracking_number'] ?? '',
            status: $trackingData['status'] ?? 'unknown',
            currentLocation: $trackingData['current_location'] ?? null,
            estimatedDeliveryDate: !empty($trackingData['estimated_delivery_date']) 
                ? new \DateTime($trackingData['estimated_delivery_date']) 
                : null,
            sender: $trackingData['sender'] ?? null,
            receiver: $trackingData['receiver'] ?? null,
            additionalInfo: $trackingData['additional_info'] ?? []
        );
    }

    private function transformTrackingHistoryResponse(array $historyData): array
    {
        return array_map(function($event) {
            return [
                'timestamp' => new \DateTime($event['timestamp']),
                'status' => $event['status'],
                'location' => $event['location'] ?? null,
                'description' => $event['description'] ?? null
            ];
        }, $historyData['events'] ?? []);
    }
}