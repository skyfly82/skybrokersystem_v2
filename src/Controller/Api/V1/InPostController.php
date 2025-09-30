<?php

declare(strict_types=1);

namespace App\Controller\Api\V1;

use App\Courier\InPost\Adapter\InPostServiceAdapter;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\Exception\CourierIntegrationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Psr\Log\LoggerInterface;

#[Route('/api/v1/inpost', name: 'api_v1_inpost_')]
class InPostController extends AbstractController
{
    public function __construct(
        private readonly InPostServiceAdapter $inpostAdapter,
        private readonly ValidatorInterface $validator,
        private readonly LoggerInterface $logger
    ) {
    }

    #[Route('/shipments', name: 'create_shipment', methods: ['POST'])]
    public function createShipment(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->json([
                    'error' => 'Invalid JSON format',
                    'message' => json_last_error_msg()
                ], Response::HTTP_BAD_REQUEST);
            }

            // Create and validate shipment request DTO
            $shipmentRequest = ShipmentRequestDTO::fromArray($data);
            $violations = $this->validator->validate($shipmentRequest);

            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[$violation->getPropertyPath()] = $violation->getMessage();
                }

                return $this->json([
                    'error' => 'Validation failed',
                    'violations' => $errors
                ], Response::HTTP_BAD_REQUEST);
            }

            // Create shipment
            $shipmentResponse = $this->inpostAdapter->createShipment($shipmentRequest);

            $this->logger->info('InPost shipment created via API', [
                'tracking_number' => $shipmentResponse->trackingNumber,
                'client_ip' => $request->getClientIp()
            ]);

            return $this->json([
                'success' => true,
                'data' => $shipmentResponse->toArray()
            ], Response::HTTP_CREATED);

        } catch (CourierIntegrationException $e) {
            $this->logger->error('InPost integration error in API', [
                'error' => $e->getMessage(),
                'context' => $e->getContext()
            ]);

            return $this->json([
                'error' => 'Courier integration error',
                'message' => $e->getMessage()
            ], Response::HTTP_SERVICE_UNAVAILABLE);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in InPost API', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->json([
                'error' => 'Internal server error',
                'message' => 'An unexpected error occurred'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/tracking/{trackingNumber}', name: 'get_tracking', methods: ['GET'])]
    public function getTracking(string $trackingNumber): JsonResponse
    {
        try {
            // Validate tracking number format
            if (!$this->inpostAdapter->validateTrackingNumber($trackingNumber)) {
                return $this->json([
                    'error' => 'Invalid tracking number format',
                    'message' => 'The provided tracking number is not in a valid InPost format'
                ], Response::HTTP_BAD_REQUEST);
            }

            // Get tracking details
            $trackingDetails = $this->inpostAdapter->getTrackingDetails($trackingNumber);

            return $this->json([
                'success' => true,
                'data' => $trackingDetails->toArray()
            ]);

        } catch (CourierIntegrationException $e) {
            return $this->json([
                'error' => 'Tracking error',
                'message' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in InPost tracking API', [
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'error' => 'Internal server error',
                'message' => 'An unexpected error occurred'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/labels/{trackingNumber}', name: 'generate_label', methods: ['POST'])]
    public function generateLabel(string $trackingNumber): JsonResponse
    {
        try {
            if (!$this->inpostAdapter->validateTrackingNumber($trackingNumber)) {
                return $this->json([
                    'error' => 'Invalid tracking number format'
                ], Response::HTTP_BAD_REQUEST);
            }

            $labelUrl = $this->inpostAdapter->generateLabel($trackingNumber);

            return $this->json([
                'success' => true,
                'data' => [
                    'tracking_number' => $trackingNumber,
                    'label_url' => $labelUrl,
                    'format' => 'pdf'
                ]
            ]);

        } catch (CourierIntegrationException $e) {
            return $this->json([
                'error' => 'Label generation error',
                'message' => $e->getMessage()
            ], Response::HTTP_SERVICE_UNAVAILABLE);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in InPost label generation API', [
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'error' => 'Internal server error',
                'message' => 'An unexpected error occurred'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/pickup-points', name: 'get_pickup_points', methods: ['GET'])]
    public function getPickupPoints(Request $request): JsonResponse
    {
        try {
            $postCode = $request->query->get('post_code');
            $latitude = $request->query->get('latitude') ? (float) $request->query->get('latitude') : null;
            $longitude = $request->query->get('longitude') ? (float) $request->query->get('longitude') : null;
            $radius = $request->query->get('radius', 10.0);

            $pickupPoints = $this->inpostAdapter->getPickupPoints(
                $postCode,
                $latitude,
                $longitude,
                (float) $radius
            );

            return $this->json([
                'success' => true,
                'data' => $pickupPoints,
                'count' => count($pickupPoints)
            ]);

        } catch (CourierIntegrationException $e) {
            return $this->json([
                'error' => 'Pickup points error',
                'message' => $e->getMessage()
            ], Response::HTTP_SERVICE_UNAVAILABLE);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in InPost pickup points API', [
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'error' => 'Internal server error',
                'message' => 'An unexpected error occurred'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/webhook', name: 'webhook', methods: ['POST'])]
    public function webhook(Request $request): JsonResponse
    {
        try {
            $payload = json_decode($request->getContent(), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->json([
                    'error' => 'Invalid JSON format'
                ], Response::HTTP_BAD_REQUEST);
            }

            $processed = $this->inpostAdapter->processWebhook($payload);

            return $this->json([
                'success' => $processed,
                'message' => $processed ? 'Webhook processed successfully' : 'Webhook processing failed'
            ], $processed ? Response::HTTP_OK : Response::HTTP_BAD_REQUEST);

        } catch (\Exception $e) {
            $this->logger->error('Error processing InPost webhook', [
                'error' => $e->getMessage(),
                'payload' => $request->getContent()
            ]);

            return $this->json([
                'error' => 'Webhook processing error'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}