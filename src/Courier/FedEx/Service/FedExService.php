<?php

declare(strict_types=1);

namespace App\Courier\FedEx\Service;

use App\Domain\Courier\Service\AbstractCourierService;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\FedEx\Exception\FedExException;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * FedEx courier service implementation
 */
class FedExService extends AbstractCourierService implements CourierIntegrationInterface
{
    private const SANDBOX_BASE_URL = 'https://apis-sandbox.fedex.com';
    private const PRODUCTION_BASE_URL = 'https://apis.fedex.com';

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
            $response = $this->makeApiRequest('POST', '/ship/v1/shipments', $payload);
            $data = $response->toArray();

            $completedShipment = $data['output']['transactionShipments'][0]['completedShipmentDetail'] ?? null;
            if (!$completedShipment) {
                throw FedExException::shipmentCreationFailed('Completed shipment detail not received');
            }

            $trackingNumber = $completedShipment['completedPackageDetails'][0]['trackingIds'][0]['trackingNumber'] ?? '';

            $this->logCourierInteraction('createShipment', [
                'tracking_number' => $trackingNumber,
                'status' => 'created'
            ]);

            return ShipmentResponseDTO::fromArray([
                'trackingNumber' => $trackingNumber,
                'shipmentId' => $completedShipment['masterTrackingId']['trackingNumber'] ?? $trackingNumber,
                'status' => 'created',
                'labelUrl' => $completedShipment['completedPackageDetails'][0]['label']['encodedLabel'] ?? null,
                'totalCost' => $completedShipment['shipmentRating']['shipmentRateDetails'][0]['totalNetCharge'] ?? null,
                'estimatedDelivery' => $completedShipment['operationalDetail']['commitDetails'][0]['commitTimestamp'] ?? null,
                'courierReference' => $trackingNumber,
            ]);
        });
    }

    public function getTrackingDetails(string $trackingNumber): TrackingDetailsDTO
    {
        $this->ensureAuthentication();

        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('POST', '/track/v1/trackingnumbers', [
                'trackingInfo' => [
                    [
                        'trackingNumberInfo' => [
                            'trackingNumber' => $trackingNumber
                        ]
                    ]
                ]
            ]);

            $data = $response->toArray();
            $trackResults = $data['output']['completeTrackResults'][0] ?? null;

            if (!$trackResults || !isset($trackResults['trackResults'])) {
                throw FedExException::trackingNotFound($trackingNumber);
            }

            $trackResult = $trackResults['trackResults'][0];
            $events = [];

            foreach ($trackResult['scanEvents'] ?? [] as $event) {
                $events[] = [
                    'date' => $event['date'] ?? null,
                    'status' => $event['eventDescription'] ?? '',
                    'description' => $event['eventDescription'] ?? '',
                    'location' => $event['scanLocation']['city'] ?? null,
                ];
            }

            return TrackingDetailsDTO::fromArray([
                'trackingNumber' => $trackingNumber,
                'status' => $trackResult['latestStatusDetail']['description'] ?? 'unknown',
                'statusDescription' => $trackResult['latestStatusDetail']['description'] ?? '',
                'estimatedDelivery' => $trackResult['estimatedDeliveryTimeWindow']['window']['begins'] ?? null,
                'deliveredAt' => $trackResult['deliveryDetails']['actualDeliveryTimestamp'] ?? null,
                'events' => $events,
                'currentLocation' => $this->getCurrentLocation($trackResult),
                'recipientName' => null,
                'recipientPhone' => null,
                'deliveryMethod' => $trackResult['serviceDetail']['description'] ?? null,
            ]);
        });
    }

    public function generateLabel(string $trackingNumber): string
    {
        throw FedExException::labelGenerationFailed($trackingNumber, 'Labels are generated during shipment creation');
    }

    public function generateTrackingNumber(): string
    {
        return '';
    }

    public function validateTrackingNumber(string $trackingNumber): bool
    {
        $patterns = [
            '/^[0-9]{12}$/',                    // FedEx Express
            '/^[0-9]{14}$/',                    // FedEx Ground
            '/^[0-9]{20}$/',                    // FedEx SmartPost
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
            $this->logger->error('Invalid FedEx webhook payload', $payload);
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

        $clientId = $this->courierSecretsService->getFedExClientId($this->isProduction ? 'production' : 'sandbox');
        $clientSecret = $this->courierSecretsService->getFedExClientSecret($this->isProduction ? 'production' : 'sandbox');

        if (!$clientId || !$clientSecret) {
            throw FedExException::authenticationFailed();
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
            throw FedExException::authenticationFailed();
        }

        $data = $response->toArray();
        $this->accessToken = $data['access_token'] ?? null;

        if (!$this->accessToken) {
            throw FedExException::authenticationFailed();
        }
    }

    private function validateShipmentRequest(ShipmentRequestDTO $request): void
    {
        if (empty($request->senderAddress) || empty($request->recipientAddress)) {
            throw FedExException::validationError('Address fields cannot be empty');
        }

        if ($request->weight <= 0 || $request->weight > 70) {
            throw FedExException::validationError("Weight must be between 0.1 and 70 kg, got: {$request->weight}");
        }
    }

    private function buildShipmentPayload(ShipmentRequestDTO $request): array
    {
        return [
            'labelResponseOptions' => 'LABEL',
            'requestedShipment' => [
                'shipper' => [
                    'contact' => [
                        'personName' => $request->senderName,
                        'emailAddress' => $request->senderEmail,
                        'phoneNumber' => $request->senderPhone ?? ''
                    ],
                    'address' => [
                        'streetLines' => [$request->senderAddress],
                        'city' => $request->senderCity ?? '',
                        'postalCode' => $request->senderPostalCode,
                        'countryCode' => $request->senderCountryCode ?? 'PL'
                    ]
                ],
                'recipients' => [
                    [
                        'contact' => [
                            'personName' => $request->recipientName,
                            'emailAddress' => $request->recipientEmail,
                            'phoneNumber' => $request->recipientPhone ?? ''
                        ],
                        'address' => [
                            'streetLines' => [$request->recipientAddress],
                            'city' => $request->recipientCity ?? '',
                            'postalCode' => $request->recipientPostalCode,
                            'countryCode' => $request->recipientCountryCode ?? 'PL'
                        ]
                    ]
                ],
                'serviceType' => $this->determineServiceType($request),
                'packagingType' => 'YOUR_PACKAGING',
                'requestedPackageLineItems' => [
                    [
                        'weight' => [
                            'value' => $request->weight,
                            'units' => 'KG'
                        ],
                        'dimensions' => [
                            'length' => $request->length ?? 10,
                            'width' => $request->width ?? 10,
                            'height' => $request->height ?? 10,
                            'units' => 'CM'
                        ]
                    ]
                ],
                'labelSpecification' => [
                    'imageType' => 'PDF',
                    'labelStockType' => 'PAPER_7X4.75'
                ]
            ]
        ];
    }

    private function determineServiceType(ShipmentRequestDTO $request): string
    {
        if ($request->serviceType) {
            return $request->serviceType;
        }

        $recipientCountry = $request->recipientCountryCode ?? 'PL';

        if ($recipientCountry === 'PL') {
            return 'FEDEX_GROUND';
        }

        return 'INTERNATIONAL_ECONOMY';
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
            $options['json'] = $data;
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
            $message = $data['errors'][0]['message'] ?? 'Unknown API error';
        } catch (\JsonException) {
            $message = 'API request failed with status ' . $statusCode;
        }

        switch ($statusCode) {
            case 401:
                $this->accessToken = null;
                throw FedExException::authenticationFailed();
            case 429:
                throw FedExException::apiRateLimit();
            default:
                throw FedExException::apiError($message, $statusCode);
        }
    }

    private function getCurrentLocation(array $trackResult): ?string
    {
        $scanEvents = $trackResult['scanEvents'] ?? [];

        if (empty($scanEvents)) {
            return null;
        }

        $latestEvent = $scanEvents[0];

        return $latestEvent['scanLocation']['city'] ?? null;
    }
}