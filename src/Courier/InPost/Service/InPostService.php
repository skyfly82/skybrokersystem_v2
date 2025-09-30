<?php

namespace App\Courier\InPost\Service;

use App\Courier\InPost\Client\InPostClient;
use App\Courier\InPost\DTO\ShipmentDTO;
use App\Courier\InPost\Exception\InPostApiException;
use App\Courier\InPost\Mapper\InPostShipmentMapper;

class InPostService
{
    private InPostClient $client;
    private InPostShipmentMapper $mapper;

    public function __construct(
        InPostClient $client, 
        InPostShipmentMapper $mapper
    ) {
        $this->client = $client;
        $this->mapper = $mapper;
    }

    /**
     * Utwórz nową przesyłkę
     * @throws InPostApiException
     */
    public function createShipment(array $shipmentData, string $organizationId): ShipmentDTO
    {
        $response = $this->client->request('POST', "/v1/organizations/{$organizationId}/shipments", $shipmentData);
        return $this->mapper->mapFromApiResponse($response);
    }

    /**
     * Pobierz przesyłki organizacji
     * @throws InPostApiException
     */
    public function getShipments(array $filters, string $token, string $organizationId): array
    {
        return $this->client->request('GET', "/v1/organizations/{$organizationId}/shipments", $filters);
    }

    /**
     * Pobierz status przesyłki
     * @throws InPostApiException
     */
    public function trackShipment(string $trackingNumber): ShipmentDTO
    {
        $response = $this->client->request('GET', "/v1/shipments/{$trackingNumber}");
        return $this->mapper->mapFromApiResponse($response);
    }

    /**
     * Pobierz listę paczkomatów
     * @throws InPostApiException
     */
    public function getPickupPoints(
        string $postCode = null,
        string $type = 'parcel_locker',
        float $latitude = null,
        float $longitude = null,
        float $radius = 10.0
    ): array {
        $params = [
            'per_page' => 100000,
            'type' => $type
        ];

        if ($postCode) {
            $params['post_code'] = $postCode;
        }

        if ($latitude && $longitude) {
            $params['latitude'] = $latitude;
            $params['longitude'] = $longitude;
            $params['radius'] = $radius; // Radius in kilometers
        }

        $response = $this->client->request('GET', '/v1/points', $params, false);

        $points = $response['points'] ?? $response;

        // Additional filtering and sorting
        return $this->filterAndSortPickupPoints($points);
    }

    private function filterAndSortPickupPoints(array $points): array
    {
        // Filter out inactive or disabled points
        $activePoints = array_filter($points, function($point) {
            return $point['status'] === 'active' &&
                   (!isset($point['is_disabled']) || $point['is_disabled'] === false);
        });

        // Sort points by priority or proximity (if coordinates were provided)
        usort($activePoints, function($a, $b) {
            // Implement custom sorting logic based on priority, distance, etc.
            return 0; // Placeholder - implement actual sorting
        });

        return $activePoints;
    }

    /**
     * Find nearest paczkomat for a given address
     */
    public function findNearestPaczkomat(string $postCode, string $street): ?array
    {
        $pickupPoints = $this->getPickupPoints($postCode);

        if (empty($pickupPoints)) {
            return null;
        }

        // In a real-world scenario, you'd use geocoding and more advanced distance calculation
        // Here, we'll just return the first point
        return $pickupPoints[0];
    }

    /**
     * Pobierz statusy przesyłek
     * @throws InPostApiException
     */
    public function getStatuses(): array
    {
        return $this->client->request('GET', '/v1/statuses', [], false);
    }

    /**
     * Wygeneruj etykietę
     * @throws InPostApiException
     */
    public function generateLabel(string $shipmentId, string $labelFormat = 'pdf'): string
    {
        $response = $this->client->request('POST', "/v1/shipments/{$shipmentId}/labels", [
            'format' => $labelFormat
        ]);

        return $response['label_url'] ?? '';
    }

    /**
     * Zamów kuriera (dispatch order)
     * @throws InPostApiException
     */
    public function schedulePickup(array $pickupData, string $organizationId): array
    {
        return $this->client->request('POST', "/v1/organizations/{$organizationId}/dispatch_orders", $pickupData);
    }

    /**
     * Usuń zamówienie kuriera
     * @throws InPostApiException
     */
    public function cancelPickup(string $pickupId): array
    {
        return $this->client->request('DELETE', "/v1/dispatch_orders/{$pickupId}");
    }

    /**
     * Pobierz szczegóły zamówienia kuriera
     * @throws InPostApiException
     */
    public function getPickupDetails(string $pickupId): array
    {
        return $this->client->request('GET', "/v1/dispatch_orders/{$pickupId}");
    }

    /**
     * Generuj etykiety dla wielu przesyłek
     * @throws InPostApiException
     */
    public function generateBatchLabels(array $shipmentIds, string $organizationId, string $format = 'Pdf'): array
    {
        return $this->client->request('POST', "/v1/organizations/{$organizationId}/shipments/labels", [
            'format' => $format,
            'shipment_ids' => $shipmentIds
        ]);
    }

    /**
     * Kup przesyłkę z ofertą
     * @throws InPostApiException
     */
    public function buyShipment(string $shipmentId, string $offerId): array
    {
        return $this->client->request('POST', "/v1/shipments/{$shipmentId}/buy", [
            'offer_id' => $offerId
        ]);
    }

    /**
     * Wybierz ofertę dla przesyłki
     * @throws InPostApiException
     */
    public function selectOffer(string $shipmentId, string $offerId): array
    {
        return $this->client->request('POST', "/v1/shipments/{$shipmentId}/select_offer", [
            'offer_id' => $offerId
        ]);
    }

    /**
     * Śledzenie przesyłki przez numer
     * @throws InPostApiException
     */
    public function trackByNumber(string $trackingNumber): array
    {
        return $this->client->request('GET', "/v1/tracking/{$trackingNumber}", [], false);
    }
}