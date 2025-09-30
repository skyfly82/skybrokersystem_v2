<?php

declare(strict_types=1);

namespace App\Courier\Pocztex\Service;

use App\Domain\Courier\Service\AbstractCourierService;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\Pocztex\Exception\PocztexException;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Pocztex courier service implementation
 */
class PocztexService extends AbstractCourierService implements CourierIntegrationInterface
{
    private const SANDBOX_BASE_URL = 'https://api-test.pocztex.pl';
    private const PRODUCTION_BASE_URL = 'https://api.pocztex.pl';

    private const TRACKING_URL = 'https://pocztex.pl/api/tracking';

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

            if (!isset($data['trackingNumber'])) {
                throw PocztexException::shipmentCreationFailed('Tracking number not received');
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
            // Use public tracking API
            $response = $this->makeTrackingRequest('GET', "/search", [
                'trackingNumber' => $trackingNumber
            ]);
            $data = $response->toArray();

            if (empty($data) || !isset($data['status'])) {
                throw PocztexException::trackingNotFound($trackingNumber);
            }

            $events = [];
            foreach ($data['trackingEvents'] ?? [] as $event) {
                $events[] = [
                    'date' => $event['eventDate'] ?? null,
                    'status' => $event['statusCode'] ?? '',
                    'description' => $event['description'] ?? '',
                    'location' => $event['location'] ?? null,
                ];
            }

            $currentStatus = $data['status'] ?? 'unknown';
            $isDelivered = in_array($currentStatus, ['DELIVERED', 'DORĘCZONO']);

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
                'deliveryMethod' => $data['serviceType'] ?? null,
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
        // Pocztex generates tracking numbers during shipment creation
        return '';
    }

    public function validateTrackingNumber(string $trackingNumber): bool
    {
        // Pocztex tracking numbers are typically 13-16 characters alphanumeric
        if (strlen($trackingNumber) < 13 || strlen($trackingNumber) > 16) {
            return false;
        }

        // Check for valid patterns
        $patterns = [
            '/^[A-Z]{2}[0-9]{9}[A-Z]{2}$/',     // Standard format
            '/^[0-9]{13,16}$/',                  // Numeric format
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $trackingNumber)) {
                return true;
            }
        }

        return false;
    }

    public function processWebhook(array $payload): bool
    {
        $trackingNumber = $payload['trackingNumber'] ?? null;
        $status = $payload['status'] ?? null;

        if (!$trackingNumber || !$status) {
            $this->logger->error('Invalid Pocztex webhook payload', $payload);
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

        $username = $this->courierSecretsService->getPocztexUsername($this->isProduction ? 'production' : 'sandbox');
        $password = $this->courierSecretsService->getPocztexPassword($this->isProduction ? 'production' : 'sandbox');

        if (!$username || !$password) {
            throw PocztexException::authenticationFailed();
        }

        $response = $this->makeApiRequest('POST', '/v1/auth/login', [
            'username' => $username,
            'password' => $password
        ]);

        $data = $response->toArray();

        if (!isset($data['accessToken'])) {
            throw PocztexException::authenticationFailed();
        }

        $this->authToken = $data['accessToken'];
    }

    private function validateShipmentRequest(ShipmentRequestDTO $request): void
    {
        if (empty($request->senderAddress) || empty($request->recipientAddress)) {
            throw PocztexException::validationError('Address fields cannot be empty');
        }

        if ($request->weight <= 0 || $request->weight > 30) {
            throw PocztexException::validationError("Weight must be between 0.1 and 30 kg, got: {$request->weight}");
        }

        // Pocztex operates only in Poland
        if ($request->recipientCountryCode && $request->recipientCountryCode !== 'PL') {
            throw PocztexException::validationError('Pocztex only supports domestic (PL) shipments');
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
                'contactInfo' => [
                    'phone' => $request->senderPhone ?? '',
                    'email' => $request->senderEmail
                ]
            ],
            'recipient' => [
                'name' => $request->recipientName,
                'address' => [
                    'street' => $request->recipientAddress,
                    'postalCode' => $request->recipientPostalCode,
                    'city' => $request->recipientCity ?? '',
                    'countryCode' => 'PL'
                ],
                'contactInfo' => [
                    'phone' => $request->recipientPhone,
                    'email' => $request->recipientEmail
                ]
            ],
            'package' => [
                'weight' => $request->weight,
                'dimensions' => [
                    'length' => $request->length ?? 10,
                    'width' => $request->width ?? 10,
                    'height' => $request->height ?? 10
                ],
                'description' => $request->description ?? 'Package',
                'value' => $request->value ?? 0
            ],
            'serviceType' => $this->determineServiceType($request),
            'additionalServices' => $this->buildAdditionalServices($request),
            'reference' => $request->reference ?? ''
        ];
    }

    private function determineServiceType(ShipmentRequestDTO $request): string
    {
        if ($request->serviceType) {
            return $request->serviceType;
        }

        // Choose service based on requirements
        if ($request->cashOnDeliveryAmount > 0) {
            return 'EXPRESS_COD';
        }

        return 'EXPRESS_STANDARD';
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
                throw PocztexException::authenticationFailed();
            case 429:
                throw PocztexException::apiRateLimit();
            default:
                throw PocztexException::apiError($message, $statusCode);
        }
    }

    private function getCurrentLocation(array $trackingData): ?string
    {
        $events = $trackingData['trackingEvents'] ?? [];

        if (empty($events)) {
            return null;
        }

        $latestEvent = end($events);

        return $latestEvent['location'] ?? null;
    }
}