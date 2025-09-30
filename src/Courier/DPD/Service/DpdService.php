<?php

declare(strict_types=1);

namespace App\Courier\DPD\Service;

use App\Domain\Courier\Service\AbstractCourierService;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\DPD\Exception\DpdException;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * DPD courier service implementation
 */
class DpdService extends AbstractCourierService implements CourierIntegrationInterface
{
    private const SANDBOX_BASE_URL = 'https://webtst.dpd.com.pl/ws-mapper-rest';
    private const PRODUCTION_BASE_URL = 'https://webportal.dpd.com.pl/ws-mapper-rest';

    private string $baseUrl;
    private bool $isProduction;
    private ?string $sessionId = null;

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
            $response = $this->makeApiRequest('POST', '/generatePackagesNumbers', $payload);
            $data = $response->toArray();

            if (!isset($data['packageNumber'])) {
                throw DpdException::shipmentCreationFailed('Package number not received');
            }

            $this->logCourierInteraction('createShipment', [
                'tracking_number' => $data['packageNumber'],
                'status' => 'created'
            ]);

            return ShipmentResponseDTO::fromArray([
                'trackingNumber' => $data['packageNumber'],
                'shipmentId' => $data['packageId'] ?? $data['packageNumber'],
                'status' => 'created',
                'labelUrl' => null, // Generated separately
                'totalCost' => null, // Need to call pricing endpoint
                'estimatedDelivery' => null,
                'courierReference' => $data['packageNumber'],
            ]);
        });
    }

    public function getTrackingDetails(string $trackingNumber): TrackingDetailsDTO
    {
        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/findPackage/{$trackingNumber}");
            $data = $response->toArray();

            if (empty($data)) {
                throw DpdException::trackingNotFound($trackingNumber);
            }

            $package = $data[0] ?? null;
            if (!$package) {
                throw DpdException::trackingNotFound($trackingNumber);
            }

            $events = [];
            foreach ($package['scanEvents'] ?? [] as $event) {
                $events[] = [
                    'date' => $event['date'] ?? null,
                    'status' => $event['scanType'] ?? '',
                    'description' => $event['description'] ?? '',
                    'location' => $event['depotName'] ?? null,
                ];
            }

            return TrackingDetailsDTO::fromArray([
                'trackingNumber' => $trackingNumber,
                'status' => $package['status'] ?? 'unknown',
                'statusDescription' => $package['statusDescription'] ?? '',
                'estimatedDelivery' => $package['estimatedDeliveryDate'] ?? null,
                'deliveredAt' => $package['status'] === 'DELIVERED' ?
                    ($package['deliveryDate'] ?? null) : null,
                'events' => $events,
                'currentLocation' => $this->getCurrentLocation($package),
                'recipientName' => $package['receiverName'] ?? null,
                'recipientPhone' => null,
                'deliveryMethod' => $package['serviceType'] ?? null,
            ]);
        });
    }

    public function generateLabel(string $trackingNumber): string
    {
        $this->ensureAuthentication();

        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/generateProtocol", [
                'packageNumbers' => [$trackingNumber],
                'outputFormat' => 'PDF'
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
        // DPD generates tracking numbers during shipment creation
        return '';
    }

    public function validateTrackingNumber(string $trackingNumber): bool
    {
        // DPD tracking numbers are typically 14 digits
        return preg_match('/^[0-9]{14}$/', $trackingNumber) === 1;
    }

    public function processWebhook(array $payload): bool
    {
        $trackingNumber = $payload['packageNumber'] ?? null;
        $status = $payload['status'] ?? null;

        if (!$trackingNumber || !$status) {
            $this->logger->error('Invalid DPD webhook payload', $payload);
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
        if ($this->sessionId) {
            return;
        }

        $username = $this->courierSecretsService->getDpdUsername($this->isProduction ? 'production' : 'sandbox');
        $password = $this->courierSecretsService->getDpdPassword($this->isProduction ? 'production' : 'sandbox');

        if (!$username || !$password) {
            throw DpdException::authenticationFailed();
        }

        $response = $this->makeApiRequest('POST', '/login', [
            'login' => $username,
            'password' => $password
        ]);

        $data = $response->toArray();

        if (!isset($data['sessionId'])) {
            throw DpdException::authenticationFailed();
        }

        $this->sessionId = $data['sessionId'];
    }

    private function validateShipmentRequest(ShipmentRequestDTO $request): void
    {
        if (empty($request->senderAddress) || empty($request->recipientAddress)) {
            throw DpdException::validationError('Address fields cannot be empty');
        }

        if ($request->weight <= 0 || $request->weight > 31.5) {
            throw DpdException::validationError("Weight must be between 0.1 and 31.5 kg, got: {$request->weight}");
        }
    }

    private function buildShipmentPayload(ShipmentRequestDTO $request): array
    {
        return [
            'sessionId' => $this->sessionId,
            'packages' => [
                [
                    'senderName' => $request->senderName,
                    'senderAddress' => $request->senderAddress,
                    'senderPostalCode' => $request->senderPostalCode,
                    'senderCity' => $request->senderCity ?? '',
                    'senderCountryCode' => $request->senderCountryCode ?? 'PL',
                    'senderPhone' => $request->senderPhone ?? '',
                    'senderEmail' => $request->senderEmail,

                    'receiverName' => $request->recipientName,
                    'receiverAddress' => $request->recipientAddress,
                    'receiverPostalCode' => $request->recipientPostalCode,
                    'receiverCity' => $request->recipientCity ?? '',
                    'receiverCountryCode' => $request->recipientCountryCode ?? 'PL',
                    'receiverPhone' => $request->recipientPhone,
                    'receiverEmail' => $request->recipientEmail,

                    'weight' => $request->weight,
                    'contents' => $request->description ?? 'Package',
                    'services' => $this->buildServices($request),
                ]
            ]
        ];
    }

    private function buildServices(ShipmentRequestDTO $request): array
    {
        $services = [];

        if ($request->insuranceValue > 0) {
            $services[] = [
                'type' => 'GUARANTEE',
                'declaredValue' => $request->insuranceValue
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
                $this->sessionId = null; // Reset session on auth failure
                throw DpdException::authenticationFailed();
            case 429:
                throw DpdException::apiRateLimit();
            default:
                throw DpdException::apiError($message, $statusCode);
        }
    }

    private function getCurrentLocation(array $packageData): ?string
    {
        $events = $packageData['scanEvents'] ?? [];

        if (empty($events)) {
            return null;
        }

        $latestEvent = end($events);

        return $latestEvent['depotName'] ?? null;
    }
}