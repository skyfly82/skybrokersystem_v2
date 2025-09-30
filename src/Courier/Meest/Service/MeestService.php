<?php

declare(strict_types=1);

namespace App\Courier\Meest\Service;

use App\Domain\Courier\Service\AbstractCourierService;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\Meest\Exception\MeestException;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Meest courier service implementation
 */
class MeestService extends AbstractCourierService implements CourierIntegrationInterface
{
    private const SANDBOX_BASE_URL = 'https://sandbox-api.meest.com';
    private const PRODUCTION_BASE_URL = 'https://api.meest.com';

    private string $baseUrl;
    private bool $isProduction;
    private ?string $accessToken = null;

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

        return $this->executeWithRetry(function () use ($payload) {
            $response = $this->makeApiRequest('POST', '/v1/shipments', $payload);
            $data = $response->toArray();

            if (!isset($data['trackingNumber'])) {
                throw MeestException::shipmentCreationFailed('Tracking number not received');
            }

            $this->logCourierInteraction('createShipment', [
                'tracking_number' => $data['trackingNumber'],
                'status' => 'created'
            ]);

            return ShipmentResponseDTO::fromArray([
                'trackingNumber' => $data['trackingNumber'],
                'shipmentId' => $data['shipmentId'] ?? $data['trackingNumber'],
                'status' => 'created',
                'labelUrl' => $data['labelUrl'] ?? null,
                'totalCost' => $data['totalCost'] ?? null,
                'estimatedDelivery' => $data['estimatedDeliveryDate'] ?? null,
                'courierReference' => $data['trackingNumber'],
            ]);
        });
    }

    public function getTrackingDetails(string $trackingNumber): TrackingDetailsDTO
    {
        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/v1/tracking/{$trackingNumber}");
            $data = $response->toArray();

            if (empty($data) || !isset($data['status'])) {
                throw MeestException::trackingNotFound($trackingNumber);
            }

            $events = [];
            foreach ($data['events'] ?? [] as $event) {
                $events[] = [
                    'date' => $event['timestamp'] ?? null,
                    'status' => $event['status'] ?? '',
                    'description' => $event['description'] ?? '',
                    'location' => $event['location'] ?? null,
                ];
            }

            return TrackingDetailsDTO::fromArray([
                'trackingNumber' => $trackingNumber,
                'status' => $data['status'] ?? 'unknown',
                'statusDescription' => $data['statusDescription'] ?? '',
                'estimatedDelivery' => $data['estimatedDeliveryDate'] ?? null,
                'deliveredAt' => $data['deliveredAt'] ?? null,
                'events' => $events,
                'currentLocation' => $this->getCurrentLocation($data),
                'recipientName' => $data['recipientName'] ?? null,
                'recipientPhone' => null,
                'deliveryMethod' => $data['serviceType'] ?? null,
            ]);
        });
    }

    public function generateLabel(string $trackingNumber): string
    {
        $this->ensureAuthentication();

        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/v1/shipments/{$trackingNumber}/label");

            $this->logCourierInteraction('generateLabel', [
                'tracking_number' => $trackingNumber,
                'format' => 'pdf',
            ]);

            return base64_encode($response->getContent());
        });
    }

    public function generateTrackingNumber(): string
    {
        return '';
    }

    public function validateTrackingNumber(string $trackingNumber): bool
    {
        // Meest tracking numbers are typically alphanumeric, 10-15 characters
        if (strlen($trackingNumber) < 10 || strlen($trackingNumber) > 15) {
            return false;
        }

        return ctype_alnum($trackingNumber);
    }

    public function processWebhook(array $payload): bool
    {
        $trackingNumber = $payload['trackingNumber'] ?? null;
        $status = $payload['status'] ?? null;

        if (!$trackingNumber || !$status) {
            $this->logger->error('Invalid Meest webhook payload', $payload);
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
        if ($this->accessToken) {
            return;
        }

        $clientId = $this->courierSecretsService->getMeestClientId($this->isProduction ? 'production' : 'sandbox');
        $clientSecret = $this->courierSecretsService->getMeestClientSecret($this->isProduction ? 'production' : 'sandbox');

        if (!$clientId || !$clientSecret) {
            throw MeestException::authenticationFailed();
        }

        $response = $this->httpClient->request('POST', $this->baseUrl . '/oauth/token', [
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            'body' => http_build_query([
                'grant_type' => 'client_credentials',
                'client_id' => $clientId,
                'client_secret' => $clientSecret
            ])
        ]);

        if ($response->getStatusCode() >= 400) {
            throw MeestException::authenticationFailed();
        }

        $data = $response->toArray();
        $this->accessToken = $data['access_token'] ?? null;

        if (!$this->accessToken) {
            throw MeestException::authenticationFailed();
        }
    }

    private function validateShipmentRequest(ShipmentRequestDTO $request): void
    {
        if (empty($request->senderAddress) || empty($request->recipientAddress)) {
            throw MeestException::validationError('Address fields cannot be empty');
        }

        if ($request->weight <= 0 || $request->weight > 68) {
            throw MeestException::validationError("Weight must be between 0.1 and 68 kg, got: {$request->weight}");
        }

        // Check supported countries
        $supportedCountries = ['PL', 'UA', 'BY', 'RU', 'KZ', 'MD', 'LT', 'LV', 'EE'];
        $recipientCountry = $request->recipientCountryCode ?? 'PL';

        if (!in_array($recipientCountry, $supportedCountries)) {
            throw MeestException::countryNotSupported($recipientCountry);
        }
    }

    private function buildShipmentPayload(ShipmentRequestDTO $request): array
    {
        return [
            'sender' => [
                'name' => $request->senderName,
                'address' => [
                    'street' => $request->senderAddress,
                    'city' => $request->senderCity ?? '',
                    'postalCode' => $request->senderPostalCode,
                    'countryCode' => $request->senderCountryCode ?? 'PL'
                ],
                'phone' => $request->senderPhone ?? '',
                'email' => $request->senderEmail
            ],
            'recipient' => [
                'name' => $request->recipientName,
                'address' => [
                    'street' => $request->recipientAddress,
                    'city' => $request->recipientCity ?? '',
                    'postalCode' => $request->recipientPostalCode,
                    'countryCode' => $request->recipientCountryCode ?? 'PL'
                ],
                'phone' => $request->recipientPhone ?? '',
                'email' => $request->recipientEmail
            ],
            'parcel' => [
                'weight' => $request->weight,
                'dimensions' => [
                    'length' => $request->length ?? 10,
                    'width' => $request->width ?? 10,
                    'height' => $request->height ?? 10
                ],
                'description' => $request->description ?? 'Package',
                'declaredValue' => $request->value ?? 0
            ],
            'serviceType' => $this->determineServiceType($request),
            'additionalServices' => $this->buildAdditionalServices($request)
        ];
    }

    private function determineServiceType(ShipmentRequestDTO $request): string
    {
        if ($request->serviceType) {
            return $request->serviceType;
        }

        $recipientCountry = $request->recipientCountryCode ?? 'PL';

        if ($recipientCountry === 'UA') {
            return 'MEEST_UKRAINE';
        }

        return 'MEEST_EUROPE';
    }

    private function buildAdditionalServices(ShipmentRequestDTO $request): array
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

        if ($this->accessToken) {
            $options['headers']['Authorization'] = 'Bearer ' . $this->accessToken;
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
                $this->accessToken = null;
                throw MeestException::authenticationFailed();
            case 429:
                throw MeestException::apiRateLimit();
            default:
                throw MeestException::apiError($message, $statusCode);
        }
    }

    private function getCurrentLocation(array $trackingData): ?string
    {
        $events = $trackingData['events'] ?? [];

        if (empty($events)) {
            return null;
        }

        $latestEvent = end($events);

        return $latestEvent['location'] ?? null;
    }
}