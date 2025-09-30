<?php

declare(strict_types=1);

namespace App\Controller\Api\V1;

use App\Courier\DTO\ShipmentRequestDto;
use App\Courier\Enum\{CourierType, ServiceType, LabelFormat};
use App\Courier\Service\CourierServiceManager;
use App\Courier\Exception\CourierException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Courier Manager API Controller
 *
 * Provides unified API endpoints for all courier operations through CourierServiceManager
 */
#[Route('/api/v1/courier-manager', name: 'api_v1_courier_manager_')]
class CourierManagerController extends AbstractController
{
    public function __construct(
        private readonly CourierServiceManager $courierManager,
        private readonly ValidatorInterface $validator
    ) {
    }

    /**
     * Get available couriers and their capabilities
     */
    #[Route('/couriers', name: 'couriers', methods: ['GET'])]
    public function getAvailableCouriers(): JsonResponse
    {
        try {
            $couriers = [];

            foreach (CourierType::cases() as $courierType) {
                $couriers[] = [
                    'type' => $courierType->value,
                    'name' => $courierType->getDisplayName(),
                    'category' => $courierType->getCategory()->value,
                    'capabilities' => [
                        'pickup_points' => $courierType->supportsPickupPoints(),
                        'cash_on_delivery' => $courierType->supportsCashOnDelivery(),
                        'insurance' => $courierType->supportsInsurance(),
                        'international' => $courierType->supportsInternationalShipping(),
                        'same_day' => $courierType->supportsSameDayDelivery(),
                        'saturday_delivery' => $courierType->supportsSaturdayDelivery(),
                    ],
                    'supported_countries' => $courierType->getSupportedCountries(),
                    'max_weight' => $courierType->getMaxWeight(),
                    'supported_formats' => $courierType->getSupportedLabelFormats(),
                ];
            }

            return $this->json([
                'status' => 'success',
                'data' => [
                    'couriers' => $couriers,
                    'total' => count($couriers)
                ]
            ]);

        } catch (\Throwable $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Failed to retrieve courier information',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Compare shipping rates across couriers
     */
    #[Route('/rates/compare', name: 'rates_compare', methods: ['POST'])]
    public function compareRates(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return $this->json([
                    'status' => 'error',
                    'message' => 'Invalid JSON payload'
                ], Response::HTTP_BAD_REQUEST);
            }

            $shipmentRequest = ShipmentRequestDto::fromArray($data);

            $violations = $this->validator->validate($shipmentRequest);
            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[] = [
                        'property' => $violation->getPropertyPath(),
                        'message' => $violation->getMessage()
                    ];
                }

                return $this->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $errors
                ], Response::HTTP_BAD_REQUEST);
            }

            $comparison = $this->courierManager->compareRates($shipmentRequest);

            return $this->json([
                'status' => 'success',
                'data' => $comparison->toArray()
            ]);

        } catch (CourierException $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Courier error occurred',
                'error' => $e->getMessage(),
                'courier_type' => $e->getCourierType()?->value
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Throwable $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Rate comparison failed',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Create a new shipment
     */
    #[Route('/shipments', name: 'create_shipment', methods: ['POST'])]
    public function createShipment(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return $this->json([
                    'status' => 'error',
                    'message' => 'Invalid JSON payload'
                ], Response::HTTP_BAD_REQUEST);
            }

            $shipmentRequest = ShipmentRequestDto::fromArray($data);

            $violations = $this->validator->validate($shipmentRequest);
            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[] = [
                        'property' => $violation->getPropertyPath(),
                        'message' => $violation->getMessage()
                    ];
                }

                return $this->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $errors
                ], Response::HTTP_BAD_REQUEST);
            }

            $shipmentResponse = $this->courierManager->createShipment($shipmentRequest);

            return $this->json([
                'status' => 'success',
                'data' => $shipmentResponse->toArray()
            ], Response::HTTP_CREATED);

        } catch (CourierException $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Courier error occurred',
                'error' => $e->getMessage(),
                'courier_type' => $e->getCourierType()?->value
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Throwable $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Shipment creation failed',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Track a shipment
     */
    #[Route('/shipments/{trackingNumber}/tracking', name: 'track_shipment', methods: ['GET'])]
    public function trackShipment(string $trackingNumber): JsonResponse
    {
        try {
            $tracking = $this->courierManager->trackShipment($trackingNumber);

            return $this->json([
                'status' => 'success',
                'data' => $tracking->toArray()
            ]);

        } catch (CourierException $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Courier error occurred',
                'error' => $e->getMessage(),
                'courier_type' => $e->getCourierType()?->value
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Throwable $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Tracking failed',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Generate shipping label
     */
    #[Route('/shipments/{shipmentId}/label', name: 'generate_label', methods: ['POST'])]
    public function generateLabel(string $shipmentId, Request $request): JsonResponse
    {
        try {
            $format = LabelFormat::tryFrom($request->query->get('format', 'pdf')) ?? LabelFormat::PDF;

            $label = $this->courierManager->generateLabel($shipmentId, $format);

            return $this->json([
                'status' => 'success',
                'data' => $label->toArray()
            ]);

        } catch (CourierException $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Courier error occurred',
                'error' => $e->getMessage(),
                'courier_type' => $e->getCourierType()?->value
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Throwable $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Label generation failed',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get pickup points
     */
    #[Route('/pickup-points', name: 'pickup_points', methods: ['GET'])]
    public function getPickupPoints(Request $request): JsonResponse
    {
        try {
            $criteria = [
                'postal_code' => $request->query->get('postal_code'),
                'city' => $request->query->get('city'),
                'latitude' => $request->query->get('latitude') ? (float) $request->query->get('latitude') : null,
                'longitude' => $request->query->get('longitude') ? (float) $request->query->get('longitude') : null,
                'radius' => $request->query->get('radius', 10),
                'type' => $request->query->get('type', 'parcel_locker'),
            ];

            $limit = (int) $request->query->get('limit', 50);

            $pickupPoints = $this->courierManager->getPickupPoints($criteria, $limit);

            return $this->json([
                'status' => 'success',
                'data' => [
                    'pickup_points' => $pickupPoints,
                    'total' => count($pickupPoints),
                    'criteria' => $criteria
                ]
            ]);

        } catch (\Throwable $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Failed to retrieve pickup points',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Bulk shipment creation
     */
    #[Route('/shipments/bulk', name: 'bulk_shipments', methods: ['POST'])]
    public function createBulkShipments(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data || !isset($data['shipments']) || !is_array($data['shipments'])) {
                return $this->json([
                    'status' => 'error',
                    'message' => 'Invalid payload. Expected "shipments" array.'
                ], Response::HTTP_BAD_REQUEST);
            }

            $shipmentRequests = [];
            foreach ($data['shipments'] as $shipmentData) {
                $shipmentRequests[] = ShipmentRequestDto::fromArray($shipmentData);
            }

            $results = $this->courierManager->createBulkShipments($shipmentRequests);

            return $this->json([
                'status' => 'success',
                'data' => $results
            ]);

        } catch (\Throwable $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Bulk shipment creation failed',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get system health status
     */
    #[Route('/health', name: 'health_status', methods: ['GET'])]
    public function getHealthStatus(): JsonResponse
    {
        try {
            $health = $this->courierManager->getHealthStatus();
            $metrics = $this->courierManager->getPerformanceMetrics();

            return $this->json([
                'status' => 'success',
                'data' => [
                    'health' => $health,
                    'metrics' => $metrics,
                    'overall_status' => $this->determineOverallStatus($health)
                ]
            ]);

        } catch (\Throwable $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Health check failed',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Test courier connections
     */
    #[Route('/test', name: 'test_connections', methods: ['GET'])]
    public function testConnections(): JsonResponse
    {
        try {
            $connectionTest = $this->courierManager->testConnection();

            return $this->json([
                'status' => 'success',
                'data' => [
                    'connections_ok' => $connectionTest,
                    'tested_at' => (new \DateTimeImmutable())->format('c')
                ]
            ]);

        } catch (\Throwable $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Connection test failed',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Determine overall system status from health data
     */
    private function determineOverallStatus(array $health): string
    {
        $availableCount = 0;
        $totalCount = count($health);

        foreach ($health as $courierHealth) {
            if ($courierHealth['available'] && !$courierHealth['circuit_breaker_open']) {
                $availableCount++;
            }
        }

        if ($availableCount === 0) {
            return 'critical';
        }

        if ($availableCount < $totalCount * 0.5) {
            return 'degraded';
        }

        if ($availableCount < $totalCount) {
            return 'warning';
        }

        return 'healthy';
    }
}