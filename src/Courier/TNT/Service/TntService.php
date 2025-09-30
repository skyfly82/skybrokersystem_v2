<?php

declare(strict_types=1);

namespace App\Courier\TNT\Service;

use App\Domain\Courier\Service\AbstractCourierService;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\TNT\Exception\TntException;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * TNT courier service implementation
 */
class TntService extends AbstractCourierService implements CourierIntegrationInterface
{
    private const SANDBOX_BASE_URL = 'https://api-test.tnt.com';
    private const PRODUCTION_BASE_URL = 'https://api.tnt.com';

    private string $baseUrl;
    private bool $isProduction;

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

        $payload = $this->buildShipmentPayload($shipmentRequest);

        return $this->executeWithRetry(function () use ($payload) {
            $response = $this->makeApiRequest('POST', '/v3/shipping', $payload);
            $data = $response->toArray();

            if (!isset($data['consignmentNumber'])) {
                throw TntException::shipmentCreationFailed('Consignment number not received');
            }

            $this->logCourierInteraction('createShipment', [
                'tracking_number' => $data['consignmentNumber'],
                'status' => 'created'
            ]);

            return ShipmentResponseDTO::fromArray([
                'trackingNumber' => $data['consignmentNumber'],
                'shipmentId' => $data['consignmentNumber'],
                'status' => 'created',
                'labelUrl' => $data['documents'][0]['encodedString'] ?? null,
                'totalCost' => $data['pricing']['totalPrice'] ?? null,
                'estimatedDelivery' => $data['estimatedDeliveryDate'] ?? null,
                'courierReference' => $data['consignmentNumber'],
            ]);
        });
    }

    public function getTrackingDetails(string $trackingNumber): TrackingDetailsDTO
    {
        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/v3/shipments/{$trackingNumber}/track");
            $data = $response->toArray();

            if (empty($data['shipmentData'])) {
                throw TntException::trackingNotFound($trackingNumber);
            }

            $shipmentData = $data['shipmentData'][0];
            $events = [];

            foreach ($shipmentData['statusData'] ?? [] as $status) {
                $events[] = [
                    'date' => $status['timestamp'] ?? null,
                    'status' => $status['statusDescription'] ?? '',
                    'description' => $status['statusDescription'] ?? '',
                    'location' => $status['depot']['name'] ?? null,
                ];
            }

            return TrackingDetailsDTO::fromArray([
                'trackingNumber' => $trackingNumber,
                'status' => $shipmentData['summary']['status'] ?? 'unknown',
                'statusDescription' => $shipmentData['summary']['statusDescription'] ?? '',
                'estimatedDelivery' => $shipmentData['summary']['estimatedDeliveryDate'] ?? null,
                'deliveredAt' => $shipmentData['summary']['deliveryDate'] ?? null,
                'events' => $events,
                'currentLocation' => $this->getCurrentLocation($shipmentData),
                'recipientName' => $shipmentData['consignee']['name'] ?? null,
                'recipientPhone' => null,
                'deliveryMethod' => $shipmentData['product']['productName'] ?? null,
            ]);
        });
    }

    public function generateLabel(string $trackingNumber): string
    {
        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/v3/shipments/{$trackingNumber}/label");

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
        // TNT tracking numbers are typically 9 digits or alphanumeric
        $patterns = [
            '/^[0-9]{9}$/',                     // Standard TNT format
            '/^[A-Z]{2}[0-9]{7}[A-Z]{2}$/',     // International format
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
        $trackingNumber = $payload['consignmentNumber'] ?? $payload['trackingNumber'] ?? null;
        $status = $payload['status'] ?? null;

        if (!$trackingNumber || !$status) {
            $this->logger->error('Invalid TNT webhook payload', $payload);
            return false;
        }

        $this->logCourierInteraction('processWebhook', [
            'tracking_number' => $trackingNumber,
            'new_status' => $status,
        ]);

        return true;
    }

    private function validateShipmentRequest(ShipmentRequestDTO $request): void
    {
        if (empty($request->senderAddress) || empty($request->recipientAddress)) {
            throw TntException::validationError('Address fields cannot be empty');
        }

        if ($request->weight <= 0 || $request->weight > 68) {
            throw TntException::validationError("Weight must be between 0.1 and 68 kg, got: {$request->weight}");
        }
    }

    private function buildShipmentPayload(ShipmentRequestDTO $request): array
    {
        return [
            'consignmentNumber' => null,
            'consignor' => [
                'name' => $request->senderName,
                'addressLine1' => $request->senderAddress,
                'city' => $request->senderCity ?? '',
                'postcode' => $request->senderPostalCode,
                'country' => $request->senderCountryCode ?? 'PL',
                'contactName' => $request->senderName,
                'phoneNumber' => $request->senderPhone ?? '',
                'emailAddress' => $request->senderEmail
            ],
            'consignee' => [
                'name' => $request->recipientName,
                'addressLine1' => $request->recipientAddress,
                'city' => $request->recipientCity ?? '',
                'postcode' => $request->recipientPostalCode,
                'country' => $request->recipientCountryCode ?? 'PL',
                'contactName' => $request->recipientName,
                'phoneNumber' => $request->recipientPhone ?? '',
                'emailAddress' => $request->recipientEmail
            ],
            'pieces' => [
                [
                    'sequenceNumber' => 1,
                    'weight' => $request->weight,
                    'length' => $request->length ?? 10,
                    'width' => $request->width ?? 10,
                    'height' => $request->height ?? 10,
                    'description' => $request->description ?? 'Package'
                ]
            ],
            'product' => [
                'code' => $this->determineProductCode($request)
            ],
            'account' => [
                'accountNumber' => $this->courierSecretsService->getTntAccountNumber(),
                'accountCountry' => 'PL'
            ]
        ];
    }

    private function determineProductCode(ShipmentRequestDTO $request): string
    {
        if ($request->serviceType) {
            return $request->serviceType;
        }

        $recipientCountry = $request->recipientCountryCode ?? 'PL';

        if ($recipientCountry === 'PL') {
            return '48H'; // TNT 48 Hours
        }

        return 'EX'; // TNT Express
    }

    private function makeApiRequest(string $method, string $endpoint, array $data = []): ResponseInterface
    {
        $username = $this->courierSecretsService->getTntUsername($this->isProduction ? 'production' : 'sandbox');
        $password = $this->courierSecretsService->getTntPassword($this->isProduction ? 'production' : 'sandbox');

        if (!$username || !$password) {
            throw TntException::authenticationFailed();
        }

        $options = [
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Authorization' => 'Basic ' . base64_encode($username . ':' . $password),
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
            $message = $data['errors'][0]['errorMessage'] ?? 'Unknown API error';
        } catch (\JsonException) {
            $message = 'API request failed with status ' . $statusCode;
        }

        switch ($statusCode) {
            case 401:
                throw TntException::authenticationFailed();
            case 429:
                throw TntException::apiRateLimit();
            default:
                throw TntException::apiError($message, $statusCode);
        }
    }

    private function getCurrentLocation(array $shipmentData): ?string
    {
        $statusData = $shipmentData['statusData'] ?? [];

        if (empty($statusData)) {
            return null;
        }

        $latestStatus = $statusData[0];

        return $latestStatus['depot']['name'] ?? null;
    }
}