<?php

declare(strict_types=1);

namespace App\Courier\InPost\Adapter;

use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Domain\Courier\Exception\CourierIntegrationException;
use App\Courier\InPost\Service\InPostService;
use App\Courier\InPost\Mapper\InPostShipmentMapper;
use App\Courier\InPost\Exception\InPostApiException;
use Psr\Log\LoggerInterface;

/**
 * Adapter that bridges existing InPostService with domain CourierIntegrationInterface
 */
class InPostServiceAdapter implements CourierIntegrationInterface
{
    private const ORGANIZATION_ID = 'default'; // This should come from configuration

    public function __construct(
        private readonly InPostService $inpostService,
        private readonly InPostShipmentMapper $mapper,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * {@inheritdoc}
     */
    public function createShipment(ShipmentRequestDTO $shipmentRequest): ShipmentResponseDTO
    {
        try {
            $this->logger->info('Creating InPost shipment', [
                'recipient' => $shipmentRequest->recipientEmail,
                'service_type' => $shipmentRequest->serviceType
            ]);

            // Convert domain DTO to InPost specific DTO
            $inpostRequest = $this->mapper->mapToInPostRequest($shipmentRequest);

            // Create shipment using existing InPost service
            $shipmentDto = $this->inpostService->createShipment(
                $inpostRequest->toApiArray(),
                self::ORGANIZATION_ID
            );

            // Convert response back to domain DTO
            $response = $this->mapper->mapToShipmentResponse([
                'tracking_number' => $shipmentDto->getTrackingNumber(),
                'id' => $shipmentDto->getTrackingNumber(), // InPost uses tracking number as ID
                'status' => $shipmentDto->getStatus(),
                'price' => $shipmentDto->getPrice(),
                'reference' => $shipmentRequest->reference,
                'created_at' => $shipmentDto->getCreatedAt()->format('Y-m-d H:i:s'),
                'pickup_point' => $shipmentDto->getPickupPoint()
            ]);

            $this->logger->info('InPost shipment created successfully', [
                'tracking_number' => $response->trackingNumber,
                'shipment_id' => $response->shipmentId
            ]);

            return $response;

        } catch (InPostApiException $e) {
            $this->logger->error('InPost API error during shipment creation', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw new CourierIntegrationException(
                'Failed to create InPost shipment: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        } catch (\Throwable $e) {
            $this->logger->error('Unexpected error during InPost shipment creation', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw new CourierIntegrationException(
                'Unexpected error creating InPost shipment: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function getTrackingDetails(string $trackingNumber): TrackingDetailsDTO
    {
        try {
            $this->logger->info('Getting InPost tracking details', [
                'tracking_number' => $trackingNumber
            ]);

            // Use tracking by number for public tracking (no auth needed)
            $trackingData = $this->inpostService->trackByNumber($trackingNumber);

            // Convert to domain DTO
            $trackingDetails = $this->mapper->mapToTrackingDetails($trackingData);

            $this->logger->info('InPost tracking details retrieved successfully', [
                'tracking_number' => $trackingNumber,
                'status' => $trackingDetails->status
            ]);

            return $trackingDetails;

        } catch (InPostApiException $e) {
            $this->logger->error('InPost API error during tracking', [
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage()
            ]);

            throw new CourierIntegrationException(
                'Failed to get InPost tracking details: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        } catch (\Throwable $e) {
            $this->logger->error('Unexpected error during InPost tracking', [
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage()
            ]);

            throw new CourierIntegrationException(
                'Unexpected error getting InPost tracking details: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function generateTrackingNumber(): string
    {
        // InPost generates tracking numbers automatically during shipment creation
        // Return a temporary placeholder that will be replaced during createShipment
        return 'INPOST_' . uniqid() . '_TEMP';
    }

    /**
     * {@inheritdoc}
     */
    public function validateTrackingNumber(string $trackingNumber): bool
    {
        // InPost tracking numbers are typically 20+ characters alphanumeric
        // Format: 6241220000000000000XX (24 characters)
        if (strlen($trackingNumber) < 18 || strlen($trackingNumber) > 30) {
            return false;
        }

        // Check if it's alphanumeric
        if (!ctype_alnum($trackingNumber)) {
            return false;
        }

        // Check for valid prefixes
        $validPrefixes = ['624', '605', '606', '607', '620'];
        foreach ($validPrefixes as $prefix) {
            if (str_starts_with($trackingNumber, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function generateLabel(string $trackingNumber): string
    {
        try {
            $this->logger->info('Generating InPost label', [
                'tracking_number' => $trackingNumber
            ]);

            // Use the shipment ID (which is the tracking number for InPost) to generate label
            $labelUrl = $this->inpostService->generateLabel($trackingNumber, 'pdf');

            if (empty($labelUrl)) {
                throw new CourierIntegrationException('Label URL not received from InPost API');
            }

            $this->logger->info('InPost label generated successfully', [
                'tracking_number' => $trackingNumber,
                'label_url' => $labelUrl
            ]);

            return $labelUrl;

        } catch (InPostApiException $e) {
            $this->logger->error('InPost API error during label generation', [
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage()
            ]);

            throw new CourierIntegrationException(
                'Failed to generate InPost label: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        } catch (\Throwable $e) {
            $this->logger->error('Unexpected error during InPost label generation', [
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage()
            ]);

            throw new CourierIntegrationException(
                'Unexpected error generating InPost label: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * {@inheritdoc}
     */
    public function processWebhook(array $payload): bool
    {
        try {
            $this->logger->info('Processing InPost webhook', [
                'payload_keys' => array_keys($payload)
            ]);

            // Validate webhook payload
            if (!isset($payload['tracking_number']) || !isset($payload['status'])) {
                $this->logger->warning('Invalid InPost webhook payload', [
                    'payload' => $payload
                ]);
                return false;
            }

            $trackingNumber = $payload['tracking_number'];
            $status = $payload['status'];

            // Log the status update
            $this->logger->info('InPost status update received', [
                'tracking_number' => $trackingNumber,
                'status' => $status,
                'timestamp' => $payload['timestamp'] ?? 'not_provided'
            ]);

            // Here you could trigger events or update your database
            // For now, we just acknowledge the webhook
            return true;

        } catch (\Throwable $e) {
            $this->logger->error('Error processing InPost webhook', [
                'error' => $e->getMessage(),
                'payload' => $payload
            ]);

            return false;
        }
    }

    /**
     * Get pickup points (InPost specific functionality)
     */
    public function getPickupPoints(
        ?string $postCode = null,
        ?float $latitude = null,
        ?float $longitude = null,
        float $radius = 10.0
    ): array {
        try {
            return $this->inpostService->getPickupPoints(
                $postCode,
                'parcel_locker',
                $latitude,
                $longitude,
                $radius
            );
        } catch (InPostApiException $e) {
            throw new CourierIntegrationException(
                'Failed to get InPost pickup points: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Find nearest paczkomat (InPost specific functionality)
     */
    public function findNearestPaczkomat(string $postCode, string $street): ?array
    {
        try {
            return $this->inpostService->findNearestPaczkomat($postCode, $street);
        } catch (InPostApiException $e) {
            throw new CourierIntegrationException(
                'Failed to find nearest InPost paczkomat: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }
}