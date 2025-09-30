<?php

declare(strict_types=1);

namespace App\Courier\BliskaPaczka\Service;

use App\Domain\Courier\Service\AbstractCourierService;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\BliskaPaczka\Exception\BliskaPaczkaException;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Bliska Paczka courier service implementation
 */
class BliskaPaczkaService extends AbstractCourierService implements CourierIntegrationInterface
{
    private const SANDBOX_BASE_URL = 'https://api-test.bliskapaczka.pl';
    private const PRODUCTION_BASE_URL = 'https://api.bliskapaczka.pl';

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
            $response = $this->makeApiRequest('POST', '/v2/order', $payload);
            $data = $response->toArray();

            if (!isset($data['number'])) {
                throw BliskaPaczkaException::shipmentCreationFailed('Order number not received');
            }

            $this->logCourierInteraction('createShipment', [
                'tracking_number' => $data['number'],
                'status' => 'created'
            ]);

            return ShipmentResponseDTO::fromArray([
                'trackingNumber' => $data['number'],
                'shipmentId' => $data['id'] ?? $data['number'],
                'status' => 'created',
                'labelUrl' => $data['waybill'] ?? null,
                'totalCost' => $data['price'] ?? null,
                'estimatedDelivery' => null,
                'courierReference' => $data['number'],
            ]);
        });
    }

    public function getTrackingDetails(string $trackingNumber): TrackingDetailsDTO
    {
        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/v1/order/{$trackingNumber}/advice_delivery");
            $data = $response->toArray();

            if (empty($data)) {
                throw BliskaPaczkaException::trackingNotFound($trackingNumber);
            }

            $events = [];
            foreach ($data['advices'] ?? [] as $advice) {
                $events[] = [
                    'date' => $advice['createdAt'] ?? null,
                    'status' => $advice['statusDescription'] ?? '',
                    'description' => $advice['statusDescription'] ?? '',
                    'location' => $advice['operatorName'] ?? null,
                ];
            }

            $currentStatus = end($data['advices'])['statusDescription'] ?? 'unknown';

            return TrackingDetailsDTO::fromArray([
                'trackingNumber' => $trackingNumber,
                'status' => $currentStatus,
                'statusDescription' => $currentStatus,
                'estimatedDelivery' => null,
                'deliveredAt' => null,
                'events' => $events,
                'currentLocation' => $this->getCurrentLocation($data),
                'recipientName' => null,
                'recipientPhone' => null,
                'deliveryMethod' => 'PICKUP_POINT',
            ]);
        });
    }

    public function generateLabel(string $trackingNumber): string
    {
        $this->ensureAuthentication();

        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/v1/order/{$trackingNumber}/waybill");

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
        // Bliska Paczka tracking numbers are typically alphanumeric, 10-20 characters
        if (strlen($trackingNumber) < 10 || strlen($trackingNumber) > 20) {
            return false;
        }

        return ctype_alnum($trackingNumber);
    }

    public function processWebhook(array $payload): bool
    {
        $trackingNumber = $payload['number'] ?? $payload['trackingNumber'] ?? null;
        $status = $payload['status'] ?? null;

        if (!$trackingNumber || !$status) {
            $this->logger->error('Invalid Bliska Paczka webhook payload', $payload);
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

        $apiKey = $this->courierSecretsService->getBliskaPaczkaApiKey($this->isProduction ? 'production' : 'sandbox');

        if (!$apiKey) {
            throw BliskaPaczkaException::authenticationFailed();
        }

        $this->authToken = $apiKey;
    }

    private function validateShipmentRequest(ShipmentRequestDTO $request): void
    {
        if (empty($request->senderAddress) || empty($request->recipientAddress)) {
            throw BliskaPaczkaException::validationError('Address fields cannot be empty');
        }

        if ($request->weight <= 0 || $request->weight > 30) {
            throw BliskaPaczkaException::validationError("Weight must be between 0.1 and 30 kg, got: {$request->weight}");
        }

        // Bliska Paczka operates only in Poland
        if ($request->recipientCountryCode && $request->recipientCountryCode !== 'PL') {
            throw BliskaPaczkaException::validationError('Bliska Paczka only supports domestic (PL) shipments');
        }

        // Requires pickup point for delivery
        if (empty($request->pickupPointId)) {
            throw BliskaPaczkaException::validationError('Pickup point ID is required for Bliska Paczka');
        }
    }

    private function buildShipmentPayload(ShipmentRequestDTO $request): array
    {
        return [
            'senderFirstName' => $request->senderName,
            'senderLastName' => '',
            'senderPhoneNumber' => $request->senderPhone ?? '',
            'senderEmail' => $request->senderEmail,
            'senderStreet' => $request->senderAddress,
            'senderBuildingNumber' => '',
            'senderFlatNumber' => '',
            'senderPostCode' => $request->senderPostalCode,
            'senderCity' => $request->senderCity ?? '',

            'receiverFirstName' => $request->recipientName,
            'receiverLastName' => '',
            'receiverPhoneNumber' => $request->recipientPhone ?? '',
            'receiverEmail' => $request->recipientEmail,

            'operatorName' => $this->determineOperator($request->pickupPointId),
            'destinationCode' => $request->pickupPointId,

            'parcel' => [
                'dimensions' => [
                    'height' => $request->height ?? 10,
                    'length' => $request->length ?? 10,
                    'width' => $request->width ?? 10,
                    'weight' => $request->weight
                ]
            ],

            'additionalInformation' => $request->description ?? '',
            'codValue' => $request->cashOnDeliveryAmount ?? 0,
            'insuranceValue' => $request->insuranceValue ?? 0,
            'reference' => $request->reference ?? ''
        ];
    }

    private function determineOperator(string $pickupPointId): string
    {
        // Determine operator based on pickup point ID format
        if (str_starts_with($pickupPointId, 'POL')) {
            return 'POLFARM';
        }

        if (str_starts_with($pickupPointId, 'RUC')) {
            return 'RUCH';
        }

        return 'POLFARM'; // Default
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
                throw BliskaPaczkaException::authenticationFailed();
            case 429:
                throw BliskaPaczkaException::apiRateLimit();
            default:
                throw BliskaPaczkaException::apiError($message, $statusCode);
        }
    }

    private function getCurrentLocation(array $trackingData): ?string
    {
        $advices = $trackingData['advices'] ?? [];

        if (empty($advices)) {
            return null;
        }

        $latestAdvice = end($advices);

        return $latestAdvice['operatorName'] ?? null;
    }

    /**
     * Get available pickup points (Bliska Paczka specific functionality)
     */
    public function getPickupPoints(?string $postCode = null, ?string $operator = null): array
    {
        try {
            $params = [];

            if ($postCode) {
                $params['postCode'] = $postCode;
            }

            if ($operator) {
                $params['operator'] = $operator;
            }

            $response = $this->makeApiRequest('GET', '/v1/pos', $params);
            return $response->toArray();

        } catch (\Throwable $e) {
            throw BliskaPaczkaException::apiError('Failed to get pickup points: ' . $e->getMessage());
        }
    }
}