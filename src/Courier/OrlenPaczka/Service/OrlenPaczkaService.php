<?php

declare(strict_types=1);

namespace App\Courier\OrlenPaczka\Service;

use App\Domain\Courier\Service\AbstractCourierService;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\OrlenPaczka\Exception\OrlenPaczkaException;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Orlen Paczka courier service implementation
 */
class OrlenPaczkaService extends AbstractCourierService implements CourierIntegrationInterface
{
    private const SANDBOX_BASE_URL = 'https://api-test.orlenpaczka.pl';
    private const PRODUCTION_BASE_URL = 'https://api.orlenpaczka.pl';

    private const TRACKING_URL = 'https://orlenpaczka.pl/api/tracking';

    private string $baseUrl;
    private bool $isProduction;
    private ?string $authToken = null;

    public function __construct(
        HttpClientInterface $httpClient,
        SecretsManagerService $secretManager,
        private readonly CourierSecretsService $courierSecretsService,
        LoggerInterface $logger,
        string $environment = 'sandbox'
    ) {
        parent::__construct($httpClient, $secretManager, $logger);

        $this->isProduction = $environment === 'production';
        $this->baseUrl = $this->isProduction ? self::PRODUCTION_BASE_URL : self::SANDBOX_BASE_URL;
    }

    public function createShipment(ShipmentRequestDTO $shipmentRequest): ShipmentResponseDTO
    {
        $this->validateShipmentRequest($shipmentRequest);
        $this->ensureAuthentication();

        $payload = $this->buildShipmentPayload($shipmentRequest);

        return $this->executeWithRetry(function () use ($payload, $shipmentRequest) {
            $response = $this->makeApiRequest('POST', '/v1/shipments', $payload);
            $data = $response->toArray();

            if (!isset($data['shipmentNumber'])) {
                throw OrlenPaczkaException::shipmentCreationFailed('Shipment number not received');
            }

            $this->logCourierInteraction('createShipment', [
                'tracking_number' => $data['shipmentNumber'],
                'status' => 'created'
            ]);

            return ShipmentResponseDTO::fromArray([
                'trackingNumber' => $data['shipmentNumber'],
                'shipmentId' => $data['shipmentId'] ?? $data['shipmentNumber'],
                'status' => 'created',
                'labelUrl' => $data['labelUrl'] ?? null,
                'totalCost' => $data['price'] ?? null,
                'estimatedDelivery' => $data['estimatedDeliveryDate'] ?? null,
                'courierReference' => $data['shipmentNumber'],
            ]);
        });
    }

    public function getTrackingDetails(string $trackingNumber): TrackingDetailsDTO
    {
        return $this->executeWithRetry(function () use ($trackingNumber) {
            // Use public tracking API
            $response = $this->makeTrackingRequest('GET', "/search/{$trackingNumber}");
            $data = $response->toArray();

            if (empty($data) || !isset($data['status'])) {
                throw OrlenPaczkaException::trackingNotFound($trackingNumber);
            }

            $events = [];
            foreach ($data['history'] ?? [] as $event) {
                $events[] = [
                    'date' => $event['date'] ?? null,
                    'status' => $event['status'] ?? '',
                    'description' => $event['description'] ?? '',
                    'location' => $event['location'] ?? null,
                ];
            }

            $currentStatus = $data['status'] ?? 'unknown';
            $isDelivered = in_array($currentStatus, ['DELIVERED', 'DORĘCZONO', 'ODBYTA']);

            return TrackingDetailsDTO::fromArray([
                'trackingNumber' => $trackingNumber,
                'status' => $currentStatus,
                'statusDescription' => $data['statusDescription'] ?? '',
                'estimatedDelivery' => $data['estimatedDeliveryDate'] ?? null,
                'deliveredAt' => $isDelivered ? ($data['deliveryDate'] ?? null) : null,
                'events' => $events,
                'currentLocation' => $this->getCurrentLocation($data),
                'recipientName' => $data['recipientName'] ?? null,
                'recipientPhone' => null,
                'deliveryMethod' => $data['deliveryMethod'] ?? 'PARCEL_LOCKER',
            ]);
        });
    }

    public function generateLabel(string $trackingNumber): string
    {
        $this->ensureAuthentication();

        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/v1/shipments/{$trackingNumber}/label", [
                'format' => 'PDF'
            ]);

            $this->logCourierInteraction('generateLabel', [
                'tracking_number' => $trackingNumber,
                'format' => 'pdf',
            ]);

            return base64_encode($response->getContent());
        });
    }

    public function generateTrackingNumber(): string
    {
        // Orlen Paczka generates tracking numbers during shipment creation
        return '';
    }

    public function validateTrackingNumber(string $trackingNumber): bool
    {
        // Orlen Paczka tracking numbers are typically 16-20 characters alphanumeric
        if (strlen($trackingNumber) < 16 || strlen($trackingNumber) > 20) {
            return false;
        }

        return ctype_alnum($trackingNumber);
    }

    public function processWebhook(array $payload): bool
    {
        $trackingNumber = $payload['shipmentNumber'] ?? $payload['trackingNumber'] ?? null;
        $status = $payload['status'] ?? null;

        if (!$trackingNumber || !$status) {
            $this->logger->error('Invalid Orlen Paczka webhook payload', $payload);
            return false;
        }

        $this->logCourierInteraction('processWebhook', [
            'tracking_number' => $trackingNumber,
            'new_status' => $status,
        ]);

        return true;
    }

    private function ensureAuthentication(): void
    {
        if ($this->authToken) {
            return;
        }

        $apiKey = $this->courierSecretsService->getOrlenPaczkaApiKey($this->isProduction ? 'production' : 'sandbox');

        if (!$apiKey) {
            throw OrlenPaczkaException::authenticationFailed();
        }

        $response = $this->makeApiRequest('POST', '/v1/auth', [
            'apiKey' => $apiKey
        ]);

        $data = $response->toArray();

        if (!isset($data['accessToken'])) {
            throw OrlenPaczkaException::authenticationFailed();
        }

        $this->authToken = $data['accessToken'];
    }

    private function validateShipmentRequest(ShipmentRequestDTO $request): void
    {
        if (empty($request->senderAddress) || empty($request->recipientAddress)) {
            throw OrlenPaczkaException::validationError('Address fields cannot be empty');
        }

        if ($request->weight <= 0 || $request->weight > 25) {
            throw OrlenPaczkaException::validationError("Weight must be between 0.1 and 25 kg, got: {$request->weight}");
        }

        // Orlen Paczka operates only in Poland
        if ($request->recipientCountryCode && $request->recipientCountryCode !== 'PL') {
            throw OrlenPaczkaException::validationError('Orlen Paczka only supports domestic (PL) shipments');
        }
    }

    private function buildShipmentPayload(ShipmentRequestDTO $request): array
    {
        return [
            'sender' => [
                'name' => $request->senderName,
                'address' => [
                    'street' => $request->senderAddress,
                    'postalCode' => $request->senderPostalCode,
                    'city' => $request->senderCity ?? '',
                    'countryCode' => 'PL'
                ],
                'phone' => $request->senderPhone ?? '',
                'email' => $request->senderEmail
            ],
            'recipient' => [
                'name' => $request->recipientName,
                'phone' => $request->recipientPhone,
                'email' => $request->recipientEmail
            ],
            'parcel' => [
                'weight' => $request->weight,
                'dimensions' => [
                    'length' => $request->length ?? 10,
                    'width' => $request->width ?? 10,
                    'height' => $request->height ?? 10
                ],
                'description' => $request->description ?? 'Package'
            ],
            'deliveryPoint' => $this->determineDeliveryPoint($request),
            'services' => $this->buildServices($request),
            'reference' => $request->reference ?? ''
        ];
    }

    private function determineDeliveryPoint(ShipmentRequestDTO $request): array
    {
        // If pickup point ID is provided, use it
        if (!empty($request->pickupPointId)) {
            return [
                'type' => 'PARCEL_LOCKER',
                'id' => $request->pickupPointId
            ];
        }

        // Default to address delivery if no pickup point specified
        return [
            'type' => 'ADDRESS',
            'address' => [
                'street' => $request->recipientAddress,
                'postalCode' => $request->recipientPostalCode,
                'city' => $request->recipientCity ?? '',
                'countryCode' => 'PL'
            ]
        ];
    }

    private function buildServices(ShipmentRequestDTO $request): array
    {
        $services = [];

        if ($request->insuranceValue > 0) {
            $services[] = [
                'type' => 'INSURANCE',
                'value' => $request->insuranceValue
            ];
        }

        if ($request->cashOnDeliveryAmount > 0) {
            $services[] = [
                'type' => 'COD',
                'amount' => $request->cashOnDeliveryAmount
            ];
        }

        return $services;
    }

    private function makeApiRequest(string $method, string $endpoint, array $data = []): ResponseInterface
    {
        $options = [
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
        ];

        if ($this->authToken) {
            $options['headers']['Authorization'] = 'Bearer ' . $this->authToken;
        }

        if (!empty($data)) {
            if ($method === 'GET') {
                $options['query'] = $data;
            } else {
                $options['json'] = $data;
            }
        }

        $response = $this->httpClient->request($method, $this->baseUrl . $endpoint, $options);

        if ($response->getStatusCode() >= 400) {
            $this->handleApiError($response);
        }

        return $response;
    }

    private function makeTrackingRequest(string $method, string $endpoint, array $params = []): ResponseInterface
    {
        $options = [
            'headers' => [
                'Accept' => 'application/json',
            ],
        ];

        if (!empty($params)) {
            $options['query'] = $params;
        }

        $response = $this->httpClient->request($method, self::TRACKING_URL . $endpoint, $options);

        if ($response->getStatusCode() >= 400) {
            $this->handleApiError($response);
        }

        return $response;
    }

    private function handleApiError(ResponseInterface $response): void
    {
        $statusCode = $response->getStatusCode();
        $content = $response->getContent(false);

        try {
            $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            $message = $data['error'] ?? $data['message'] ?? 'Unknown API error';
        } catch (\JsonException) {
            $message = 'API request failed with status ' . $statusCode;
        }

        switch ($statusCode) {
            case 401:
                $this->authToken = null; // Reset token on auth failure
                throw OrlenPaczkaException::authenticationFailed();
            case 429:
                throw OrlenPaczkaException::apiRateLimit();
            default:
                throw OrlenPaczkaException::apiError($message, $statusCode);
        }
    }

    private function getCurrentLocation(array $trackingData): ?string
    {
        $history = $trackingData['history'] ?? [];

        if (empty($history)) {
            return null;
        }

        $latestEvent = end($history);

        return $latestEvent['location'] ?? null;
    }

    /**
     * Get available pickup points (Orlen Paczka specific functionality)
     */
    public function getPickupPoints(
        ?string $postCode = null,
        ?float $latitude = null,
        ?float $longitude = null,
        float $radius = 10.0
    ): array {
        try {
            $params = [];

            if ($postCode) {
                $params['postalCode'] = $postCode;
            }

            if ($latitude && $longitude) {
                $params['latitude'] = $latitude;
                $params['longitude'] = $longitude;
                $params['radius'] = $radius;
            }

            $response = $this->makeTrackingRequest('GET', '/pickup-points', $params);
            return $response->toArray();

        } catch (\Throwable $e) {
            throw OrlenPaczkaException::apiError('Failed to get pickup points: ' . $e->getMessage());
        }
    }
}