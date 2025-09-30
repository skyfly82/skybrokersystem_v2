<?php

declare(strict_types=1);

namespace App\Courier\GLS\Service;

use App\Domain\Courier\Service\AbstractCourierService;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\GLS\Exception\GlsException;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * GLS courier service implementation
 */
class GlsService extends AbstractCourierService implements CourierIntegrationInterface
{
    private const SANDBOX_BASE_URL = 'https://api-test.gls-poland.com';
    private const PRODUCTION_BASE_URL = 'https://api.gls-poland.com';

    private const TRACKING_URL = 'https://gls-group.eu/app/service/open/rest/PL/pl';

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
            $response = $this->makeApiRequest('POST', '/v1/parcels', $payload);
            $data = $response->toArray();

            if (!isset($data['parcelNumber'])) {
                throw GlsException::shipmentCreationFailed('Parcel number not received');
            }

            $this->logCourierInteraction('createShipment', [
                'tracking_number' => $data['parcelNumber'],
                'status' => 'created'
            ]);

            return ShipmentResponseDTO::fromArray([
                'trackingNumber' => $data['parcelNumber'],
                'shipmentId' => $data['parcelId'] ?? $data['parcelNumber'],
                'status' => 'created',
                'labelUrl' => $data['labelUrl'] ?? null,
                'totalCost' => $data['price'] ?? null,
                'estimatedDelivery' => $data['estimatedDeliveryDate'] ?? null,
                'courierReference' => $data['parcelNumber'],
            ]);
        });
    }

    public function getTrackingDetails(string $trackingNumber): TrackingDetailsDTO
    {
        return $this->executeWithRetry(function () use ($trackingNumber) {
            // Use public tracking API
            $response = $this->makeTrackingRequest('GET', "/parcel/search", [
                'match' => $trackingNumber,
                'caller' => 'witt002'
            ]);
            $data = $response->toArray();

            if (empty($data['tuStatus']) || empty($data['tuStatus'][0])) {
                throw GlsException::trackingNotFound($trackingNumber);
            }

            $parcelData = $data['tuStatus'][0];
            $events = [];

            foreach ($parcelData['history'] ?? [] as $event) {
                $events[] = [
                    'date' => $event['date'] . ' ' . ($event['time'] ?? ''),
                    'status' => $event['evtDscr'] ?? '',
                    'description' => $event['evtDscr'] ?? '',
                    'location' => $event['address']['city'] ?? null,
                ];
            }

            $currentStatus = $parcelData['progressBar']['statusInfo']['statusText'] ?? 'unknown';
            $isDelivered = $parcelData['progressBar']['statusInfo']['statusBar'] === 4;

            return TrackingDetailsDTO::fromArray([
                'trackingNumber' => $trackingNumber,
                'status' => $currentStatus,
                'statusDescription' => $parcelData['progressBar']['statusInfo']['statusDescription'] ?? '',
                'estimatedDelivery' => null, // Not provided in tracking response
                'deliveredAt' => $isDelivered ? ($parcelData['history'][0]['date'] ?? null) : null,
                'events' => $events,
                'currentLocation' => $this->getCurrentLocation($parcelData),
                'recipientName' => $parcelData['consignee']['name'] ?? null,
                'recipientPhone' => null,
                'deliveryMethod' => $parcelData['serviceArea'] ?? null,
            ]);
        });
    }

    public function generateLabel(string $trackingNumber): string
    {
        $this->ensureAuthentication();

        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/v1/parcels/{$trackingNumber}/label", [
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
        // GLS generates tracking numbers during shipment creation
        return '';
    }

    public function validateTrackingNumber(string $trackingNumber): bool
    {
        // GLS tracking numbers are typically 11 digits
        return preg_match('/^[0-9]{11}$/', $trackingNumber) === 1;
    }

    public function processWebhook(array $payload): bool
    {
        $trackingNumber = $payload['parcelNumber'] ?? $payload['trackingNumber'] ?? null;
        $status = $payload['status'] ?? null;

        if (!$trackingNumber || !$status) {
            $this->logger->error('Invalid GLS webhook payload', $payload);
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

        $username = $this->courierSecretsService->getGlsUsername($this->isProduction ? 'production' : 'sandbox');
        $password = $this->courierSecretsService->getGlsPassword($this->isProduction ? 'production' : 'sandbox');

        if (!$username || !$password) {
            throw GlsException::authenticationFailed();
        }

        $response = $this->makeApiRequest('POST', '/v1/auth/login', [
            'username' => $username,
            'password' => $password
        ]);

        $data = $response->toArray();

        if (!isset($data['token'])) {
            throw GlsException::authenticationFailed();
        }

        $this->authToken = $data['token'];
    }

    private function validateShipmentRequest(ShipmentRequestDTO $request): void
    {
        if (empty($request->senderAddress) || empty($request->recipientAddress)) {
            throw GlsException::validationError('Address fields cannot be empty');
        }

        if ($request->weight <= 0 || $request->weight > 40) {
            throw GlsException::validationError("Weight must be between 0.1 and 40 kg, got: {$request->weight}");
        }
    }

    private function buildShipmentPayload(ShipmentRequestDTO $request): array
    {
        return [
            'addresses' => [
                'sender' => [
                    'name1' => $request->senderName,
                    'street1' => $request->senderAddress,
                    'zipcode' => $request->senderPostalCode,
                    'city' => $request->senderCity ?? '',
                    'country' => $request->senderCountryCode ?? 'PL',
                    'phone' => $request->senderPhone ?? '',
                    'email' => $request->senderEmail
                ],
                'consignee' => [
                    'name1' => $request->recipientName,
                    'street1' => $request->recipientAddress,
                    'zipcode' => $request->recipientPostalCode,
                    'city' => $request->recipientCity ?? '',
                    'country' => $request->recipientCountryCode ?? 'PL',
                    'phone' => $request->recipientPhone,
                    'email' => $request->recipientEmail
                ]
            ],
            'parcels' => [
                [
                    'weight' => $request->weight,
                    'content' => $request->description ?? 'Package',
                    'reference' => $request->reference ?? ''
                ]
            ],
            'productCode' => $this->determineProductCode($request),
            'services' => $this->buildServices($request)
        ];
    }

    private function determineProductCode(ShipmentRequestDTO $request): string
    {
        // Default to standard parcel service
        if ($request->serviceType) {
            return $request->serviceType;
        }

        // Determine based on destination and services
        $recipientCountry = $request->recipientCountryCode ?? 'PL';

        if ($recipientCountry === 'PL') {
            return 'BUSINESS_PARCEL'; // Domestic
        }

        return 'EUROPEAN_PARCEL'; // International
    }

    private function buildServices(ShipmentRequestDTO $request): array
    {
        $services = [];

        if ($request->insuranceValue > 0) {
            $services[] = [
                'type' => 'IDENT',
                'info1' => (string) $request->insuranceValue
            ];
        }

        if ($request->cashOnDeliveryAmount > 0) {
            $services[] = [
                'type' => 'COD',
                'info1' => (string) $request->cashOnDeliveryAmount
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
                throw GlsException::authenticationFailed();
            case 429:
                throw GlsException::apiRateLimit();
            default:
                throw GlsException::apiError($message, $statusCode);
        }
    }

    private function getCurrentLocation(array $parcelData): ?string
    {
        $history = $parcelData['history'] ?? [];

        if (empty($history)) {
            return null;
        }

        $latestEvent = $history[0]; // First in array is latest

        return $latestEvent['address']['city'] ?? null;
    }
}