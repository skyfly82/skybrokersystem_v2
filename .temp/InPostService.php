<?php

declare(strict_types=1);

namespace App\Courier\Service;

use App\Courier\DTO\{
    ShipmentRequestDto,
    ShipmentResponseDto,
    TrackingDto,
    TrackingEventDto,
    LabelDto,
    PickupPointDto,
    PickupScheduleDto,
    OpeningHourDto
};
use App\Courier\Enum\{CourierType, ShipmentStatus, ServiceType, LabelFormat};
use App\Courier\Exception\{CourierException, ShipmentException, LabelException};
use App\Domain\Courier\InPost\Service\InPostApiClient;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * InPost courier service implementation
 *
 * Integrates with InPost API using the new unified architecture
 */
class InPostService extends AbstractCourierService
{
    private ?InPostApiClient $apiClient = null;

    public function __construct(
        HttpClientInterface $httpClient,
        LoggerInterface $logger,
        array $config = []
    ) {
        parent::__construct($httpClient, $logger, $config);

        if (!empty($config)) {
            $this->initializeApiClient($config);
        }
    }

    private function initializeApiClient(array $config): void
    {
        $this->apiClient = new InPostApiClient(
            $this->httpClient,
            $config['api_url'] ?? 'https://sandbox-api-shipx-pl.easypack24.net',
            $config['token'] ?? '',
            $config['organization_id'] ?? ''
        );
    }

    public function getCourierType(): CourierType
    {
        return CourierType::INPOST;
    }

    public function getSupportedServiceTypes(): array
    {
        return [
            ServiceType::STANDARD,
            ServiceType::EXPRESS,
            ServiceType::LOCKER,
            ServiceType::PICKUP_POINT,
        ];
    }

    public function getSupportedLabelFormats(): array
    {
        return ['pdf', 'zpl'];
    }

    public function authenticate(): bool
    {
        if ($this->apiClient === null) {
            throw CourierException::authenticationFailed(
                $this->getCourierType(),
                'API client not initialized'
            );
        }

        try {
            $this->isAuthenticated = $this->apiClient->testConnection();
            $this->logOperation('authenticate', ['success' => $this->isAuthenticated]);

            return $this->isAuthenticated;

        } catch (\Exception $e) {
            $this->logError('authenticate', $e);
            throw CourierException::authenticationFailed($this->getCourierType(), $e->getMessage(), $e);
        }
    }

    public function createShipment(ShipmentRequestDto $request): ShipmentResponseDto
    {
        $this->validateShipmentRequest($request);

        if (!$this->isAuthenticated && !$this->authenticate()) {
            throw CourierException::authenticationFailed($this->getCourierType());
        }

        try {
            $shipmentData = $this->mapRequestToInPostFormat($request);
            $response = $this->apiClient->createShipment($shipmentData);

            $this->logOperation('create_shipment', [
                'shipment_id' => $response['id'] ?? null,
                'tracking_number' => $response['tracking_number'] ?? null,
            ]);

            return $this->mapInPostResponseToDto($response, $request);

        } catch (\Exception $e) {
            $this->logError('create_shipment', $e, ['request' => $request->toArray()]);
            throw $this->handleHttpException($e, 'create_shipment');
        }
    }

    public function trackShipment(string $trackingNumber): TrackingDto
    {
        if (!$this->isAuthenticated && !$this->authenticate()) {
            throw CourierException::authenticationFailed($this->getCourierType());
        }

        try {
            $response = $this->apiClient->trackShipment($trackingNumber);

            $this->logOperation('track_shipment', ['tracking_number' => $trackingNumber]);

            return $this->mapInPostTrackingToDto($response, $trackingNumber);

        } catch (\Exception $e) {
            $this->logError('track_shipment', $e, ['tracking_number' => $trackingNumber]);

            if (str_contains($e->getMessage(), '404')) {
                throw ShipmentException::trackingUnavailable($trackingNumber, $this->getCourierType());
            }

            throw $this->handleHttpException($e, 'track_shipment');
        }
    }

    public function generateLabel(string $shipmentId, LabelFormat $format = LabelFormat::PDF): LabelDto
    {
        $this->validateLabelFormat($format);

        if (!$this->isAuthenticated && !$this->authenticate()) {
            throw CourierException::authenticationFailed($this->getCourierType());
        }

        try {
            $labelContent = $this->apiClient->getShipmentLabel($shipmentId, $format);

            $this->logOperation('generate_label', [
                'shipment_id' => $shipmentId,
                'format' => $format,
            ]);

            $filename = sprintf('inpost_label_%s.%s', $shipmentId, $format);

            return match ($format) {
                'pdf' => LabelDto::createPdf($labelContent, $filename),
                'zpl' => LabelDto::createZpl($labelContent, $filename),
                default => throw LabelException::unsupportedFormat($format, $this->getSupportedLabelFormats(), $this->getCourierType()),
            };

        } catch (\Exception $e) {
            $this->logError('generate_label', $e, ['shipment_id' => $shipmentId]);

            if (str_contains($e->getMessage(), '404')) {
                throw LabelException::notAvailable($shipmentId, 'Shipment not found', $this->getCourierType());
            }

            throw $this->handleHttpException($e, 'generate_label');
        }
    }

    public function cancelShipment(string $shipmentId): bool
    {
        // InPost API doesn't have explicit cancel endpoint
        // This would need to be implemented based on InPost's cancellation process
        throw ShipmentException::cancellationFailed(
            $shipmentId,
            'Shipment cancellation not supported via API',
            $this->getCourierType()
        );
    }

    public function getPickupPoints(array $criteria = [], int $limit = 50, float $radius = 10.0): array
    {
        try {
            $params = $this->mapCriteriaToInPostParams($criteria);
            $params['per_page'] = min($limit, 100);

            $response = $this->apiClient->getParcelLockers($params);

            $this->logOperation('get_pickup_points', ['criteria' => $criteria, 'limit' => $limit]);

            return array_map(
                fn(array $point) => $this->mapInPostPointToDto($point),
                $response['items'] ?? []
            );

        } catch (\Exception $e) {
            $this->logError('get_pickup_points', $e, ['criteria' => $criteria]);
            throw $this->handleHttpException($e, 'get_pickup_points');
        }
    }

    public function schedulePickup(PickupScheduleDto $schedule): string
    {
        if (!$this->isAuthenticated && !$this->authenticate()) {
            throw CourierException::authenticationFailed($this->getCourierType());
        }

        try {
            $dispatchOrderData = [
                'shipments' => $schedule->shipmentIds,
                'address' => [
                    'street' => $schedule->pickupAddress,
                    'city' => $schedule->pickupCity,
                    'post_code' => $schedule->pickupPostalCode,
                    'country_code' => $schedule->pickupCountry,
                ],
                'contact' => [
                    'name' => $schedule->contactName,
                    'phone' => $this->cleanPhoneNumber($schedule->contactPhone),
                    'email' => $schedule->contactEmail,
                ],
            ];

            $response = $this->apiClient->createDispatchOrder($dispatchOrderData);

            $this->logOperation('schedule_pickup', [
                'dispatch_order_id' => $response['id'] ?? null,
                'shipment_count' => count($schedule->shipmentIds),
            ]);

            return $response['id'] ?? '';

        } catch (\Exception $e) {
            $this->logError('schedule_pickup', $e, ['schedule' => $schedule->toArray()]);
            throw $this->handleHttpException($e, 'schedule_pickup');
        }
    }

    public function testConnection(): bool
    {
        if ($this->apiClient === null) {
            return false;
        }

        try {
            return $this->apiClient->testConnection();
        } catch (\Exception) {
            return false;
        }
    }

    /**
     * Map universal request DTO to InPost API format
     */
    private function mapRequestToInPostFormat(ShipmentRequestDto $request): array
    {
        $shipmentData = [
            'receiver' => [
                'name' => $request->recipientName,
                'email' => $request->recipientEmail,
                'phone' => $this->cleanPhoneNumber($request->recipientPhone),
            ],
            'parcels' => [
                [
                    'dimensions' => [
                        'length' => $request->length,
                        'width' => $request->width,
                        'height' => $request->height,
                    ],
                    'weight' => [
                        'amount' => $request->weight,
                        'unit' => 'kg',
                    ],
                ],
            ],
            'insurance' => [
                'amount' => $request->insuranceAmount ?? 0,
                'currency' => $request->currency,
            ],
        ];

        // Add delivery method specific data
        if ($request->isPickupPointDelivery()) {
            $shipmentData['delivery_method'] = 'inpost_locker_standard';
            $shipmentData['parcels'][0]['locker'] = [
                'id' => $request->pickupPointId,
            ];
        } else {
            $shipmentData['delivery_method'] = match ($request->serviceType) {
                ServiceType::EXPRESS => 'inpost_courier_express',
                default => 'inpost_courier_standard',
            };

            $shipmentData['receiver']['address'] = [
                'street' => $request->recipientStreet,
                'city' => $request->recipientCity,
                'post_code' => $request->recipientPostalCode,
                'country_code' => $request->recipientCountry,
            ];
        }

        // Add COD if specified
        if ($request->hasCashOnDelivery()) {
            $shipmentData['cod'] = [
                'amount' => $request->codAmount,
                'currency' => $request->currency,
            ];
        }

        // Add custom reference
        if ($request->reference) {
            $shipmentData['reference'] = $request->reference;
        }

        return $shipmentData;
    }

    /**
     * Map InPost response to universal DTO
     */
    private function mapInPostResponseToDto(array $response, ShipmentRequestDto $request): ShipmentResponseDto
    {
        return new ShipmentResponseDto(
            shipmentId: $response['id'],
            trackingNumber: $response['tracking_number'],
            courierType: $this->getCourierType(),
            serviceType: $request->serviceType,
            status: ShipmentStatus::fromInPostStatus($response['status'] ?? 'created'),
            totalCost: (float) ($response['calculated_charge_amount'] ?? 0.0),
            currency: $response['currency'] ?? 'PLN',
            createdAt: new \DateTimeImmutable($response['created_at'] ?? 'now'),
            estimatedDelivery: isset($response['estimated_delivery_date'])
                ? new \DateTimeImmutable($response['estimated_delivery_date'])
                : null,
            externalId: $response['id'],
            metadata: ['inpost_data' => $response],
        );
    }

    /**
     * Map InPost tracking response to universal DTO
     */
    private function mapInPostTrackingToDto(array $response, string $trackingNumber): TrackingDto
    {
        $events = array_map(
            fn(array $event) => new TrackingEventDto(
                timestamp: new \DateTimeImmutable($event['datetime']),
                status: ShipmentStatus::fromInPostStatus($event['status']),
                description: $event['description'] ?? '',
                location: $event['location'] ?? null,
                metadata: $event
            ),
            $response['tracking_details'] ?? []
        );

        $currentStatus = ShipmentStatus::fromInPostStatus($response['status'] ?? 'unknown');

        return new TrackingDto(
            trackingNumber: $trackingNumber,
            courierType: $this->getCourierType(),
            currentStatus: $currentStatus,
            lastUpdated: new \DateTimeImmutable($response['updated_at'] ?? 'now'),
            events: $events,
            metadata: ['inpost_data' => $response],
        );
    }

    /**
     * Map InPost pickup point to universal DTO
     */
    private function mapInPostPointToDto(array $point): PickupPointDto
    {
        $openingHours = [];
        if (isset($point['opening_hours'])) {
            foreach ($point['opening_hours'] as $day => $hours) {
                $openingHours[] = new OpeningHourDto(
                    dayOfWeek: $this->mapDayToNumber($day),
                    openTime: $hours['start'] ?? '00:00',
                    closeTime: $hours['end'] ?? '23:59',
                    isOpen: $hours['start'] !== null
                );
            }
        }

        return new PickupPointDto(
            id: $point['name'],
            name: $point['name'],
            type: $point['type'] ?? 'parcel_locker',
            courierType: $this->getCourierType(),
            street: $point['address']['street'],
            city: $point['address']['city'],
            postalCode: $point['address']['post_code'],
            country: $point['address']['country'] ?? 'PL',
            latitude: (float) $point['location']['latitude'],
            longitude: (float) $point['location']['longitude'],
            isActive: $point['status'] === 'operating',
            services: $point['functions'] ?? [],
            openingHours: $openingHours,
            description: $point['description'] ?? null,
            metadata: ['inpost_data' => $point],
        );
    }

    /**
     * Map criteria to InPost API parameters
     */
    private function mapCriteriaToInPostParams(array $criteria): array
    {
        $params = [];

        if (isset($criteria['city'])) {
            $params['city'] = $criteria['city'];
        }

        if (isset($criteria['postal_code'])) {
            $params['post_code'] = $criteria['postal_code'];
        }

        if (isset($criteria['latitude'], $criteria['longitude'])) {
            $params['latitude'] = $criteria['latitude'];
            $params['longitude'] = $criteria['longitude'];
            if (isset($criteria['radius'])) {
                $params['radius'] = $criteria['radius'];
            }
        }

        return $params;
    }

    /**
     * Map day name to number
     */
    private function mapDayToNumber(string $day): int
    {
        return match (strtolower($day)) {
            'monday' => 1,
            'tuesday' => 2,
            'wednesday' => 3,
            'thursday' => 4,
            'friday' => 5,
            'saturday' => 6,
            'sunday' => 0,
            default => 0,
        };
    }
}