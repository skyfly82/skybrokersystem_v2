<?php

declare(strict_types=1);

namespace App\Courier\Ambro\Service;

use App\Domain\Courier\Service\AbstractCourierService;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\Ambro\Exception\AmbroException;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Ambro courier service implementation
 */
class AmbroService extends AbstractCourierService implements CourierIntegrationInterface
{
    private const SANDBOX_BASE_URL = 'https://api-test.ambro.eu';
    private const PRODUCTION_BASE_URL = 'https://api.ambro.eu';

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

        return $this->executeWithRetry(function () use ($payload) {
            $response = $this->makeApiRequest('POST', '/v1/shipments', $payload);
            $data = $response->toArray();

            if (!isset($data['shipmentNumber'])) {
                throw AmbroException::shipmentCreationFailed('Shipment number not received');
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
                'totalCost' => $data['totalPrice'] ?? null,
                'estimatedDelivery' => $data['estimatedDeliveryDate'] ?? null,
                'courierReference' => $data['shipmentNumber'],
            ]);
        });
    }

    public function getTrackingDetails(string $trackingNumber): TrackingDetailsDTO
    {
        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/v1/tracking/{$trackingNumber}");
            $data = $response->toArray();

            if (empty($data) || !isset($data['status'])) {
                throw AmbroException::trackingNotFound($trackingNumber);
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
        // Ambro tracking numbers are typically 10-15 digits
        return preg_match('/^[0-9]{10,15}$/', $trackingNumber) === 1;
    }

    public function processWebhook(array $payload): bool
    {
        $trackingNumber = $payload['shipmentNumber'] ?? $payload['trackingNumber'] ?? null;
        $status = $payload['status'] ?? null;

        if (!$trackingNumber || !$status) {
            $this->logger->error('Invalid Ambro webhook payload', $payload);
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

        $username = $this->courierSecretsService->getAmbroUsername($this->isProduction ? 'production' : 'sandbox');
        $password = $this->courierSecretsService->getAmbroPassword($this->isProduction ? 'production' : 'sandbox');

        if (!$username || !$password) {
            throw AmbroException::authenticationFailed();
        }

        $response = $this->makeApiRequest('POST', '/v1/auth/login', [
            'username' => $username,
            'password' => $password
        ]);

        $data = $response->toArray();

        if (!isset($data['token'])) {
            throw AmbroException::authenticationFailed();
        }

        $this->authToken = $data['token'];
    }

    private function validateShipmentRequest(ShipmentRequestDTO $request): void
    {
        if (empty($request->senderAddress) || empty($request->recipientAddress)) {
            throw AmbroException::validationError('Address fields cannot be empty');
        }

        if ($request->weight <= 0 || $request->weight > 50) {
            throw AmbroException::validationError("Weight must be between 0.1 and 50 kg, got: {$request->weight}");
        }

        // Check supported countries
        $supportedCountries = ['PL', 'DE', 'CZ', 'SK', 'AT', 'HU'];
        $recipientCountry = $request->recipientCountryCode ?? 'PL';

        if (!in_array($recipientCountry, $supportedCountries)) {
            throw AmbroException::countryNotSupported($recipientCountry);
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
                'contact' => [
                    'phone' => $request->senderPhone ?? '',
                    'email' => $request->senderEmail
                ]
            ],
            'recipient' => [
                'name' => $request->recipientName,
                'address' => [
                    'street' => $request->recipientAddress,
                    'city' => $request->recipientCity ?? '',
                    'postalCode' => $request->recipientPostalCode,
                    'countryCode' => $request->recipientCountryCode ?? 'PL'
                ],
                'contact' => [
                    'phone' => $request->recipientPhone ?? '',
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
                'description' => $request->description ?? 'Package'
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

        // Determine based on destination and urgency
        $recipientCountry = $request->recipientCountryCode ?? 'PL';

        if ($recipientCountry === 'PL') {
            return 'DOMESTIC_EXPRESS';
        }

        return 'INTERNATIONAL_EXPRESS';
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
                $this->authToken = null;
                throw AmbroException::authenticationFailed();
            case 429:
                throw AmbroException::apiRateLimit();
            default:
                throw AmbroException::apiError($message, $statusCode);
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