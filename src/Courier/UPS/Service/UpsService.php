<?php

declare(strict_types=1);

namespace App\Courier\UPS\Service;

use App\Domain\Courier\Service\AbstractCourierService;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Courier\UPS\Exception\UpsException;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * UPS courier service implementation
 */
class UpsService extends AbstractCourierService implements CourierIntegrationInterface
{
    private const SANDBOX_BASE_URL = 'https://wwwcie.ups.com/api';
    private const PRODUCTION_BASE_URL = 'https://onlinetools.ups.com/api';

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

        return $this->executeWithRetry(function () use ($payload, $shipmentRequest) {
            $response = $this->makeApiRequest('POST', '/shipments/v1/ship', $payload);
            $data = $response->toArray();

            $shipmentResults = $data['ShipmentResponse']['ShipmentResults'] ?? null;
            if (!$shipmentResults || empty($shipmentResults['ShipmentIdentificationNumber'])) {
                throw UpsException::shipmentCreationFailed('Shipment identification number not received');
            }

            $trackingNumber = $shipmentResults['PackageResults'][0]['TrackingNumber'] ??
                              $shipmentResults['ShipmentIdentificationNumber'];

            $this->logCourierInteraction('createShipment', [
                'tracking_number' => $trackingNumber,
                'status' => 'created'
            ]);

            return ShipmentResponseDTO::fromArray([
                'trackingNumber' => $trackingNumber,
                'shipmentId' => $shipmentResults['ShipmentIdentificationNumber'],
                'status' => 'created',
                'labelUrl' => $shipmentResults['PackageResults'][0]['ShippingLabel']['GraphicImage'] ?? null,
                'totalCost' => $shipmentResults['ShipmentCharges']['TotalCharges']['MonetaryValue'] ?? null,
                'estimatedDelivery' => null, // UPS doesn't provide this in shipment response
                'courierReference' => $shipmentResults['ShipmentIdentificationNumber'],
            ]);
        });
    }

    public function getTrackingDetails(string $trackingNumber): TrackingDetailsDTO
    {
        $this->ensureAuthentication();

        return $this->executeWithRetry(function () use ($trackingNumber) {
            $response = $this->makeApiRequest('GET', "/track/v1/details/{$trackingNumber}");
            $data = $response->toArray();

            $trackResponse = $data['trackResponse'] ?? null;
            if (!$trackResponse || empty($trackResponse['shipment'])) {
                throw UpsException::trackingNotFound($trackingNumber);
            }

            $shipment = $trackResponse['shipment'][0];
            $package = $shipment['package'][0] ?? $shipment;

            $events = [];
            foreach ($package['activity'] ?? [] as $activity) {
                $events[] = [
                    'date' => $activity['date'] . ' ' . ($activity['time'] ?? ''),
                    'status' => $activity['status']['description'] ?? '',
                    'description' => $activity['status']['description'] ?? '',
                    'location' => $activity['location']['address']['city'] ?? null,
                ];
            }

            $currentStatus = $package['currentStatus']['description'] ?? 'unknown';
            $isDelivered = $package['currentStatus']['type'] === 'D';

            return TrackingDetailsDTO::fromArray([
                'trackingNumber' => $trackingNumber,
                'status' => $currentStatus,
                'statusDescription' => $package['currentStatus']['description'] ?? '',
                'estimatedDelivery' => $package['deliveryDate'][0]['date'] ?? null,
                'deliveredAt' => $isDelivered ? ($package['deliveryInformation']['deliveryDate'] ?? null) : null,
                'events' => $events,
                'currentLocation' => $this->getCurrentLocation($package),
                'recipientName' => $shipment['shipper']['name'] ?? null,
                'recipientPhone' => null,
                'deliveryMethod' => $shipment['service']['description'] ?? null,
            ]);
        });
    }

    public function generateLabel(string $trackingNumber): string
    {
        $this->ensureAuthentication();

        return $this->executeWithRetry(function () use ($trackingNumber) {
            // UPS doesn't have a separate label generation endpoint
            // Labels are generated during shipment creation
            throw UpsException::labelGenerationFailed($trackingNumber, 'Labels are generated during shipment creation');
        });
    }

    public function generateTrackingNumber(): string
    {
        // UPS generates tracking numbers during shipment creation
        return '';
    }

    public function validateTrackingNumber(string $trackingNumber): bool
    {
        // UPS tracking numbers can be various formats
        $patterns = [
            '/^1Z[A-Z0-9]{16}$/',               // Standard UPS format
            '/^[0-9]{18}$/',                    // UPS Mail Innovations
            '/^T[0-9]{10}$/',                   // UPS Freight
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
        $status = $payload['statusCode'] ?? null;

        if (!$trackingNumber || !$status) {
            $this->logger->error('Invalid UPS webhook payload', $payload);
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

        $clientId = $this->courierSecretsService->getUpsClientId($this->isProduction ? 'production' : 'sandbox');
        $clientSecret = $this->courierSecretsService->getUpsClientSecret($this->isProduction ? 'production' : 'sandbox');

        if (!$clientId || !$clientSecret) {
            throw UpsException::authenticationFailed();
        }

        $response = $this->httpClient->request('POST', $this->baseUrl . '/security/v1/oauth/token', [
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Authorization' => 'Basic ' . base64_encode($clientId . ':' . $clientSecret),
            ],
            'body' => 'grant_type=client_credentials'
        ]);

        if ($response->getStatusCode() >= 400) {
            throw UpsException::authenticationFailed();
        }

        $data = $response->toArray();

        if (!isset($data['access_token'])) {
            throw UpsException::authenticationFailed();
        }

        $this->accessToken = $data['access_token'];
    }

    private function validateShipmentRequest(ShipmentRequestDTO $request): void
    {
        if (empty($request->senderAddress) || empty($request->recipientAddress)) {
            throw UpsException::validationError('Address fields cannot be empty');
        }

        if ($request->weight <= 0 || $request->weight > 70) {
            throw UpsException::validationError("Weight must be between 0.1 and 70 kg, got: {$request->weight}");
        }
    }

    private function buildShipmentPayload(ShipmentRequestDTO $request): array
    {
        return [
            'ShipmentRequest' => [
                'Request' => [
                    'SubVersion' => '1801',
                    'RequestOption' => 'nonvalidate'
                ],
                'Shipment' => [
                    'Description' => $request->description ?? 'Package',
                    'Shipper' => [
                        'Name' => $request->senderName,
                        'AttentionName' => $request->senderName,
                        'ShipperNumber' => $this->courierSecretsService->getUpsAccountNumber(),
                        'Address' => [
                            'AddressLine' => [$request->senderAddress],
                            'City' => $request->senderCity ?? '',
                            'PostalCode' => $request->senderPostalCode,
                            'CountryCode' => $request->senderCountryCode ?? 'PL'
                        ],
                        'Phone' => [
                            'Number' => $request->senderPhone ?? ''
                        ]
                    ],
                    'ShipTo' => [
                        'Name' => $request->recipientName,
                        'AttentionName' => $request->recipientName,
                        'Address' => [
                            'AddressLine' => [$request->recipientAddress],
                            'City' => $request->recipientCity ?? '',
                            'PostalCode' => $request->recipientPostalCode,
                            'CountryCode' => $request->recipientCountryCode ?? 'PL'
                        ],
                        'Phone' => [
                            'Number' => $request->recipientPhone ?? ''
                        ]
                    ],
                    'Service' => [
                        'Code' => $this->determineServiceCode($request),
                        'Description' => 'UPS Service'
                    ],
                    'Package' => [
                        [
                            'Description' => $request->description ?? 'Package',
                            'Packaging' => [
                                'Code' => '02', // Customer Supplied Package
                                'Description' => 'Package'
                            ],
                            'Dimensions' => [
                                'UnitOfMeasurement' => [
                                    'Code' => 'CM',
                                    'Description' => 'Centimeters'
                                ],
                                'Length' => (string) ($request->length ?? 10),
                                'Width' => (string) ($request->width ?? 10),
                                'Height' => (string) ($request->height ?? 10)
                            ],
                            'PackageWeight' => [
                                'UnitOfMeasurement' => [
                                    'Code' => 'KGS',
                                    'Description' => 'Kilograms'
                                ],
                                'Weight' => (string) $request->weight
                            ]
                        ]
                    ],
                    'ShipmentServiceOptions' => $this->buildServiceOptions($request)
                ],
                'LabelSpecification' => [
                    'LabelImageFormat' => [
                        'Code' => 'PDF'
                    ],
                    'HTTPUserAgent' => 'Mozilla/4.5'
                ]
            ]
        ];
    }

    private function determineServiceCode(ShipmentRequestDTO $request): string
    {
        if ($request->serviceType) {
            return $request->serviceType;
        }

        $recipientCountry = $request->recipientCountryCode ?? 'PL';

        // Determine service based on destination
        if ($recipientCountry === 'PL') {
            return '11'; // UPS Standard
        }

        return '08'; // UPS Expedited (international)
    }

    private function buildServiceOptions(ShipmentRequestDTO $request): array
    {
        $options = [];

        if ($request->insuranceValue > 0) {
            $options['DeclaredValue'] = [
                'CurrencyCode' => 'PLN',
                'MonetaryValue' => (string) $request->insuranceValue
            ];
        }

        if ($request->cashOnDeliveryAmount > 0) {
            $options['COD'] = [
                'CODCode' => '3',
                'CODFundsCode' => '0',
                'CODAmount' => [
                    'CurrencyCode' => 'PLN',
                    'MonetaryValue' => (string) $request->cashOnDeliveryAmount
                ]
            ];
        }

        return $options;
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
            $message = $data['response']['errors'][0]['message'] ??
                      $data['error_description'] ??
                      'Unknown API error';
        } catch (\JsonException) {
            $message = 'API request failed with status ' . $statusCode;
        }

        switch ($statusCode) {
            case 401:
                $this->accessToken = null; // Reset token on auth failure
                throw UpsException::authenticationFailed();
            case 429:
                throw UpsException::apiRateLimit();
            default:
                throw UpsException::apiError($message, $statusCode);
        }
    }

    private function getCurrentLocation(array $packageData): ?string
    {
        $activities = $packageData['activity'] ?? [];

        if (empty($activities)) {
            return null;
        }

        $latestActivity = $activities[0]; // First in array is latest

        return $latestActivity['location']['address']['city'] ?? null;
    }
}