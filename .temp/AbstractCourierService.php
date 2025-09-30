<?php

declare(strict_types=1);

namespace App\Courier\Service;

use App\Courier\Contracts\{CourierApiInterface, CourierRateInterface, CourierTrackingInterface, CourierLabelInterface, CourierPickupInterface};
use App\Courier\DTO\{ShipmentRequestDto, ShipmentResponseDto, TrackingDto, LabelDto, PickupPointDto, PickupScheduleDto, RateRequestDto, RateResponseDto, AddressDto, ParcelDto, TrackingEventDto};
use App\Courier\Enum\{CourierType, ShipmentStatus, ServiceType, LabelFormat};
use App\Courier\Exception\{CourierException, ShipmentException, LabelException};
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Abstract base class for all courier service implementations
 *
 * Provides common functionality and enforces consistent behavior
 * across different courier service implementations
 */
abstract class AbstractCourierService implements
    CourierApiInterface,
    CourierRateInterface,
    CourierTrackingInterface,
    CourierLabelInterface,
    CourierPickupInterface
{
    protected bool $isAuthenticated = false;
    protected array $configuration = [];

    public function __construct(
        protected readonly HttpClientInterface $httpClient,
        protected readonly LoggerInterface $logger,
        array $config = []
    ) {
        $this->configuration = $config;
    }

    /**
     * Get courier type
     */
    abstract public function getCourierType(): CourierType;

    /**
     * Get supported service types
     *
     * @return array<ServiceType>
     */
    abstract public function getSupportedServiceTypes(): array;

    /**
     * Get supported label formats
     *
     * @return array<LabelFormat>
     */
    abstract public function getSupportedLabelFormats(): array;

    // =====================================
    // Abstract methods for implementations
    // =====================================

    /**
     * Internal method to create shipment via API
     */
    abstract protected function doCreateShipment(ShipmentRequestDto $request): ShipmentResponseDto;

    /**
     * Internal method to track shipment via API
     */
    abstract protected function doTrackShipment(string $trackingNumber): TrackingDto;

    /**
     * Internal method to generate label via API
     */
    abstract protected function doGenerateLabel(string $shipmentId, LabelFormat $format): LabelDto;

    /**
     * Internal method to get rates via API
     */
    abstract protected function doGetRates(RateRequestDto $request): array;

    /**
     * Internal method to get pickup points via API
     */
    abstract protected function doGetPickupPoints(array $criteria, int $limit, float $radius): array;

    /**
     * Internal method to schedule pickup via API
     */
    abstract protected function doSchedulePickup(PickupScheduleDto $schedule): string;

    /**
     * Validate shipment request data
     */
    protected function validateShipmentRequest(ShipmentRequestDto $request): void
    {
        $courierType = $this->getCourierType();

        // Check weight limits
        if ($request->weight > $courierType->getMaxWeight()) {
            throw ShipmentException::invalidData(
                'weight',
                sprintf('Weight %.2f kg exceeds maximum %.2f kg for %s',
                    $request->weight,
                    $courierType->getMaxWeight(),
                    $courierType->getDisplayName()
                ),
                $courierType
            );
        }

        // Check service type support
        if (!in_array($request->serviceType, $this->getSupportedServiceTypes(), true)) {
            throw ShipmentException::invalidData(
                'service_type',
                sprintf('Service type %s not supported by %s',
                    $request->serviceType->value,
                    $courierType->getDisplayName()
                ),
                $courierType
            );
        }

        // Check country support
        $supportedCountries = $courierType->getSupportedCountries();
        if (!in_array('*', $supportedCountries) &&
            !in_array($request->recipientCountry, $supportedCountries)) {
            throw ShipmentException::invalidData(
                'recipient_country',
                sprintf('Country %s not supported by %s',
                    $request->recipientCountry,
                    $courierType->getDisplayName()
                ),
                $courierType
            );
        }

        // Check pickup point requirement
        if ($request->serviceType->requiresPickupPoint() && empty($request->pickupPointId)) {
            throw ShipmentException::invalidData(
                'pickup_point_id',
                'Pickup point ID is required for this service type',
                $courierType
            );
        }

        // Check COD support
        if ($request->hasCashOnDelivery() && !$courierType->supportsCashOnDelivery()) {
            throw ShipmentException::invalidData(
                'cod_amount',
                sprintf('Cash on delivery not supported by %s', $courierType->getDisplayName()),
                $courierType
            );
        }
    }

    /**
     * Validate label format
     */
    protected function validateLabelFormat(LabelFormat $format): void
    {
        $supportedFormats = $this->getSupportedLabelFormats();

        if (!in_array($format, $supportedFormats, true)) {
            throw LabelException::unsupportedFormat(
                $format->value,
                array_map(fn($f) => $f->value, $supportedFormats),
                $this->getCourierType()
            );
        }
    }

    /**
     * Log courier operation
     */
    protected function logOperation(string $operation, array $context = []): void
    {
        $this->logger->info(
            sprintf('[%s] %s', $this->getCourierType()->value, $operation),
            array_merge(['courier_type' => $this->getCourierType()->value], $context)
        );
    }

    /**
     * Log courier error
     */
    protected function logError(string $operation, \Throwable $error, array $context = []): void
    {
        $this->logger->error(
            sprintf('[%s] %s failed: %s', $this->getCourierType()->value, $operation, $error->getMessage()),
            array_merge([
                'courier_type' => $this->getCourierType()->value,
                'error' => $error->getMessage(),
                'error_code' => $error->getCode(),
                'trace' => $error->getTraceAsString(),
            ], $context)
        );
    }

    /**
     * Handle HTTP client exceptions
     */
    protected function handleHttpException(\Throwable $exception, string $operation): CourierException
    {
        $this->logError($operation, $exception);

        if (method_exists($exception, 'getResponse')) {
            $response = $exception->getResponse();
            $statusCode = $response->getStatusCode();

            return CourierException::apiError(
                $this->getCourierType(),
                sprintf('HTTP %d: %s', $statusCode, $exception->getMessage()),
                $statusCode,
                $exception
            );
        }

        return CourierException::apiError(
            $this->getCourierType(),
            $exception->getMessage(),
            0,
            $exception
        );
    }

    /**
     * Get configuration value
     */
    protected function getConfig(string $key, mixed $default = null): mixed
    {
        return $this->configuration[$key] ?? $default;
    }

    /**
     * Check if service is authenticated
     */
    public function isAuthenticated(): bool
    {
        return $this->isAuthenticated;
    }

    /**
     * Get service configuration
     */
    public function getConfiguration(): array
    {
        return [
            'courier_type' => $this->getCourierType()->value,
            'display_name' => $this->getCourierType()->getDisplayName(),
            'supported_service_types' => array_map(
                fn(ServiceType $type) => $type->value,
                $this->getSupportedServiceTypes()
            ),
            'supported_label_formats' => array_map(fn($f) => $f->value, $this->getSupportedLabelFormats()),
            'max_weight' => $this->getCourierType()->getMaxWeight(),
            'supported_countries' => $this->getCourierType()->getSupportedCountries(),
            'supports_pickup_points' => $this->getCourierType()->supportsPickupPoints(),
            'supports_cod' => $this->getCourierType()->supportsCashOnDelivery(),
            'supports_insurance' => $this->getCourierType()->supportsInsurance(),
            'is_authenticated' => $this->isAuthenticated,
        ];
    }

    /**
     * Generate unique reference for shipment
     */
    protected function generateReference(string $prefix = ''): string
    {
        $timestamp = time();
        $random = mt_rand(1000, 9999);

        return ($prefix ? $prefix . '_' : '') . $timestamp . '_' . $random;
    }

    /**
     * Clean phone number for API
     */
    protected function cleanPhoneNumber(string $phone): string
    {
        // Remove all non-digit characters
        $cleaned = preg_replace('/\D/', '', $phone);

        // Add country code if missing (assuming Poland +48)
        if (strlen($cleaned) === 9) {
            $cleaned = '48' . $cleaned;
        }

        return $cleaned;
    }

    /**
     * Format address for API
     */
    protected function formatAddress(string $street, string $city, string $postalCode): array
    {
        return [
            'street' => trim($street),
            'city' => trim($city),
            'postal_code' => str_replace(' ', '', $postalCode),
        ];
    }

    // =====================================
    // CourierApiInterface Implementation
    // =====================================

    /**
     * {@inheritdoc}
     */
    public function createShipment(ShipmentRequestDto $request): ShipmentResponseDto
    {
        $this->logOperation('create_shipment', ['reference' => $request->reference]);

        try {
            $this->validateShipmentRequest($request);

            if (!$this->isAuthenticated()) {
                $this->authenticate();
            }

            return $this->doCreateShipment($request);
        } catch (\Throwable $e) {
            throw $this->handleHttpException($e, 'create_shipment');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function trackShipment(string $trackingNumber): TrackingDto
    {
        $this->logOperation('track_shipment', ['tracking_number' => $trackingNumber]);

        try {
            if (!$this->isAuthenticated()) {
                $this->authenticate();
            }

            return $this->doTrackShipment($trackingNumber);
        } catch (\Throwable $e) {
            throw $this->handleHttpException($e, 'track_shipment');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function generateLabel(string $shipmentId, LabelFormat $format = LabelFormat::PDF): LabelDto
    {
        $this->logOperation('generate_label', ['shipment_id' => $shipmentId, 'format' => $format->value]);

        try {
            $this->validateLabelFormat($format);

            if (!$this->isAuthenticated()) {
                $this->authenticate();
            }

            return $this->doGenerateLabel($shipmentId, $format);
        } catch (\Throwable $e) {
            throw $this->handleHttpException($e, 'generate_label');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function cancelShipment(string $shipmentId): bool
    {
        $this->logOperation('cancel_shipment', ['shipment_id' => $shipmentId]);

        // Default implementation - override in specific courier services
        throw CourierException::notImplemented(
            $this->getCourierType(),
            'Shipment cancellation not implemented for this courier'
        );
    }


    /**
     * {@inheritdoc}
     */
    public function schedulePickup(PickupScheduleDto $schedule): string
    {
        $this->logOperation('schedule_pickup');

        try {
            if (!$this->isAuthenticated()) {
                $this->authenticate();
            }

            return $this->doSchedulePickup($schedule);
        } catch (\Throwable $e) {
            throw $this->handleHttpException($e, 'schedule_pickup');
        }
    }

    // =====================================
    // CourierRateInterface Implementation
    // =====================================

    /**
     * {@inheritdoc}
     */
    public function getRates(RateRequestDto $request): array
    {
        $this->logOperation('get_rates');

        try {
            if (!$this->isAuthenticated()) {
                $this->authenticate();
            }

            return $this->doGetRates($request);
        } catch (\Throwable $e) {
            throw $this->handleHttpException($e, 'get_rates');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getRate(RateRequestDto $request): RateResponseDto
    {
        $rates = $this->getRates($request);

        if (empty($rates)) {
            throw CourierException::noRatesFound($this->getCourierType());
        }

        return reset($rates);
    }

    /**
     * {@inheritdoc}
     */
    public function validateRateRequest(RateRequestDto $request): bool
    {
        // Basic validation - can be overridden by specific implementations
        $courierType = $this->getCourierType();

        // Check weight
        if ($request->parcel->weight > $courierType->getMaxWeight()) {
            return false;
        }

        // Check countries
        $supportedCountries = $courierType->getSupportedCountries();
        if (!in_array('*', $supportedCountries) &&
            !in_array($request->recipientAddress->country, $supportedCountries)) {
            return false;
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function getAvailableServices(string $originCountry, string $destinationCountry): array
    {
        return array_map(
            fn(ServiceType $type) => $type->value,
            $this->getSupportedServiceTypes()
        );
    }

    // =====================================
    // CourierTrackingInterface Implementation
    // =====================================

    /**
     * {@inheritdoc}
     */
    public function trackMultipleShipments(array $trackingNumbers): array
    {
        $results = [];

        foreach ($trackingNumbers as $trackingNumber) {
            try {
                $results[$trackingNumber] = $this->trackShipment($trackingNumber);
            } catch (CourierException $e) {
                // Continue with other tracking numbers, log the error
                $this->logError('track_multiple_shipments', $e, ['tracking_number' => $trackingNumber]);
            }
        }

        return $results;
    }

    /**
     * {@inheritdoc}
     */
    public function getTrackingHistory(string $trackingNumber): array
    {
        // Default implementation - get current status and return as single event
        $tracking = $this->trackShipment($trackingNumber);
        return $tracking->events;
    }

    /**
     * {@inheritdoc}
     */
    public function subscribeToTracking(string $trackingNumber, string $webhookUrl): bool
    {
        // Default implementation - override in specific courier services
        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function isValidTrackingNumber(string $trackingNumber): bool
    {
        // Basic validation - override in specific courier services
        return !empty(trim($trackingNumber)) && strlen(trim($trackingNumber)) >= 8;
    }

    // =====================================
    // CourierLabelInterface Implementation
    // =====================================


    /**
     * {@inheritdoc}
     */
    public function generateMultipleLabels(array $shipmentIds, LabelFormat $format = LabelFormat::PDF): array
    {
        $labels = [];

        foreach ($shipmentIds as $shipmentId) {
            try {
                $labels[$shipmentId] = $this->generateLabel($shipmentId, $format);
            } catch (CourierException $e) {
                $this->logError('generate_multiple_labels', $e, ['shipment_id' => $shipmentId]);
            }
        }

        return $labels;
    }

    /**
     * {@inheritdoc}
     */
    public function generateReturnLabel(string $shipmentId, LabelFormat $format = LabelFormat::PDF): LabelDto
    {
        // Default implementation - override in specific courier services
        throw CourierException::notImplemented(
            $this->getCourierType(),
            'Return label generation not implemented for this courier'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function canGenerateLabel(string $shipmentId): bool
    {
        // Default implementation - assume labels can be generated
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function getLabelDimensions(LabelFormat $format): array
    {
        return match ($format) {
            LabelFormat::PDF => ['width' => 10.0, 'height' => 15.0, 'unit' => 'cm'],
            LabelFormat::ZPL, LabelFormat::EPL => ['width' => 10.0, 'height' => 15.0, 'unit' => 'cm'],
            LabelFormat::PNG, LabelFormat::JPEG => ['width' => 400, 'height' => 600, 'unit' => 'px'],
            default => ['width' => 10.0, 'height' => 15.0, 'unit' => 'cm'],
        };
    }

    // =====================================
    // CourierPickupInterface Implementation
    // =====================================

    /**
     * {@inheritdoc}
     */
    public function getPickupPoints(array $criteria = [], int $limit = 50, float $radius = 10.0): array
    {
        $this->logOperation('get_pickup_points', ['criteria' => $criteria, 'limit' => $limit]);

        try {
            if (!$this->isAuthenticated()) {
                $this->authenticate();
            }

            return $this->doGetPickupPoints($criteria, $limit, $radius);
        } catch (\Throwable $e) {
            throw $this->handleHttpException($e, 'get_pickup_points');
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getPickupPoint(string $pickupPointId): PickupPointDto
    {
        $points = $this->getPickupPoints(['id' => $pickupPointId], 1);

        if (empty($points)) {
            throw CourierException::pickupPointNotFound($this->getCourierType(), $pickupPointId);
        }

        return reset($points);
    }

    /**
     * {@inheritdoc}
     */
    public function cancelPickup(string $pickupId): bool
    {
        // Default implementation - override in specific courier services
        throw CourierException::notImplemented(
            $this->getCourierType(),
            'Pickup cancellation not implemented for this courier'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function getPickupAvailability(string $postalCode, \DateTimeImmutable $date): array
    {
        // Default implementation - override in specific courier services
        return [
            'available' => true,
            'time_slots' => [
                ['start' => '09:00', 'end' => '12:00'],
                ['start' => '14:00', 'end' => '17:00'],
            ]
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function isPickupPointCompatible(string $pickupPointId, string $serviceType): bool
    {
        // Default implementation - assume all pickup points are compatible
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function searchPickupPointsByCoordinates(
        float $latitude,
        float $longitude,
        float $radius = 5.0,
        int $limit = 20
    ): array {
        return $this->getPickupPoints([
            'coordinates' => ['lat' => $latitude, 'lng' => $longitude]
        ], $limit, $radius);
    }
}