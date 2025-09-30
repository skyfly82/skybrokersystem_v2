<?php

declare(strict_types=1);

namespace App\Courier\Controller;

use App\Courier\DTO\ShipmentRequestDto;
use App\Courier\Enum\{CourierType, ServiceType};
use App\Courier\Exception\{CourierException, ShipmentException};
use App\Courier\Service\CourierServiceManager;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Example API controller demonstrating courier service usage
 */
#[Route('/api/courier', name: 'api_courier_')]
class CourierApiController extends AbstractController
{
    public function __construct(
        private readonly CourierServiceManager $courierManager,
        private readonly ValidatorInterface $validator,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Create shipment
     */
    #[Route('/shipments', name: 'create_shipment', methods: ['POST'])]
    public function createShipment(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return $this->json(['error' => 'Invalid JSON'], Response::HTTP_BAD_REQUEST);
            }

            // Create shipment request DTO
            $shipmentRequest = ShipmentRequestDto::fromArray($data);

            // Validate request
            $violations = $this->validator->validate($shipmentRequest);
            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[$violation->getPropertyPath()] = $violation->getMessage();
                }
                return $this->json(['validation_errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            // Get preferred courier if specified
            $preferredCourier = null;
            if (isset($data['preferred_courier'])) {
                $preferredCourier = CourierType::from($data['preferred_courier']);
            }

            // Create shipment
            $response = $this->courierManager->createShipment(
                $shipmentRequest,
                $preferredCourier,
                $data['enable_fallback'] ?? true
            );

            return $this->json([
                'success' => true,
                'data' => $response->toArray(),
            ]);

        } catch (ShipmentException $e) {
            $this->logger->error('Shipment creation failed', [
                'error' => $e->getMessage(),
                'courier_type' => $e->getCourierType()?->value,
                'context' => $e->getContext(),
            ]);

            return $this->json([
                'error' => $e->getMessage(),
                'courier_type' => $e->getCourierType()?->value,
                'context' => $e->getContext(),
            ], Response::HTTP_BAD_REQUEST);

        } catch (CourierException $e) {
            $this->logger->error('Courier service error', [
                'error' => $e->getMessage(),
                'courier_type' => $e->getCourierType()?->value,
            ]);

            return $this->json([
                'error' => 'Courier service error',
                'message' => $e->getMessage(),
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }
    }

    /**
     * Track shipment
     */
    #[Route('/shipments/{trackingNumber}/track', name: 'track_shipment', methods: ['GET'])]
    public function trackShipment(
        string $trackingNumber,
        Request $request
    ): JsonResponse {
        try {
            $courierType = null;
            if ($request->query->has('courier')) {
                $courierType = CourierType::from($request->query->get('courier'));
            }

            $tracking = $this->courierManager->trackShipment($trackingNumber, $courierType);

            return $this->json([
                'success' => true,
                'data' => $tracking->toArray(),
            ]);

        } catch (ShipmentException $e) {
            return $this->json([
                'error' => 'Tracking not found',
                'message' => $e->getMessage(),
                'tracking_number' => $trackingNumber,
            ], Response::HTTP_NOT_FOUND);

        } catch (CourierException $e) {
            $this->logger->error('Tracking failed', [
                'tracking_number' => $trackingNumber,
                'error' => $e->getMessage(),
            ]);

            return $this->json([
                'error' => 'Tracking service error',
                'message' => $e->getMessage(),
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }
    }

    /**
     * Generate label
     */
    #[Route('/shipments/{shipmentId}/label', name: 'generate_label', methods: ['GET'])]
    public function generateLabel(
        string $shipmentId,
        Request $request
    ): Response {
        try {
            $courierType = CourierType::from($request->query->get('courier', 'inpost'));
            $format = $request->query->get('format', 'pdf');

            $label = $this->courierManager->generateLabel($shipmentId, $courierType, $format);

            return new Response(
                $label->content,
                Response::HTTP_OK,
                $label->getDownloadHeaders()
            );

        } catch (CourierException $e) {
            $this->logger->error('Label generation failed', [
                'shipment_id' => $shipmentId,
                'error' => $e->getMessage(),
            ]);

            return $this->json([
                'error' => 'Label generation failed',
                'message' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Find pickup points
     */
    #[Route('/pickup-points', name: 'find_pickup_points', methods: ['GET'])]
    public function findPickupPoints(Request $request): JsonResponse
    {
        try {
            $criteria = [];

            if ($request->query->has('city')) {
                $criteria['city'] = $request->query->get('city');
            }

            if ($request->query->has('postal_code')) {
                $criteria['postal_code'] = $request->query->get('postal_code');
            }

            if ($request->query->has('latitude') && $request->query->has('longitude')) {
                $criteria['latitude'] = (float) $request->query->get('latitude');
                $criteria['longitude'] = (float) $request->query->get('longitude');
                $criteria['radius'] = (int) $request->query->get('radius', 10);
            }

            $courierType = null;
            if ($request->query->has('courier')) {
                $courierType = CourierType::from($request->query->get('courier'));
            }

            $limit = min((int) $request->query->get('limit', 50), 100);

            $pickupPoints = $this->courierManager->findPickupPoints($criteria, $courierType, $limit);

            return $this->json([
                'success' => true,
                'data' => array_map(fn($point) => $point->toArray(), $pickupPoints),
                'count' => count($pickupPoints),
            ]);

        } catch (CourierException $e) {
            $this->logger->error('Pickup points search failed', [
                'criteria' => $criteria ?? [],
                'error' => $e->getMessage(),
            ]);

            return $this->json([
                'error' => 'Pickup points search failed',
                'message' => $e->getMessage(),
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }
    }

    /**
     * Get available couriers for service type
     */
    #[Route('/available-couriers/{serviceType}', name: 'available_couriers', methods: ['GET'])]
    public function getAvailableCouriers(string $serviceType): JsonResponse
    {
        try {
            $service = ServiceType::from($serviceType);
            $couriers = $this->courierManager->getAvailableCouriersForService($service);

            return $this->json([
                'success' => true,
                'service_type' => $serviceType,
                'available_couriers' => array_map(
                    fn(CourierType $courier) => [
                        'type' => $courier->value,
                        'name' => $courier->getDisplayName(),
                        'supports_pickup_points' => $courier->supportsPickupPoints(),
                        'supports_cod' => $courier->supportsCashOnDelivery(),
                        'supports_insurance' => $courier->supportsInsurance(),
                        'max_weight' => $courier->getMaxWeight(),
                    ],
                    $couriers
                ),
            ]);

        } catch (\ValueError $e) {
            return $this->json([
                'error' => 'Invalid service type',
                'message' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Get service statistics
     */
    #[Route('/statistics', name: 'statistics', methods: ['GET'])]
    public function getStatistics(): JsonResponse
    {
        $statistics = $this->courierManager->getServiceStatistics();

        return $this->json([
            'success' => true,
            'data' => $statistics,
        ]);
    }
}