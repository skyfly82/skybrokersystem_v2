<?php

declare(strict_types=1);

namespace App\Controller\Api\V1;

use App\Courier\Contracts\CourierApiInterface;
use App\Courier\DTO\{
    ShipmentRequestDto,
    PickupScheduleDto
};
use App\Courier\Exception\CourierException;
use App\Courier\Service\CourierServiceManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use OpenApi\Attributes as OA;
use Psr\Log\LoggerInterface;
use Nelmio\ApiDocBundle\Annotation\Model;

#[AsController]
#[Route('/api/v1/courier', name: 'api_v1_courier_')]
#[OA\Tag(name: 'Courier API', description: 'Courier integration operations')]
class CourierApiController extends AbstractController
{
    public function __construct(
        private readonly CourierServiceManager $courierManager,
        private readonly ValidatorInterface $validator,
        #[Autowire(service: 'limiter.api_courier')]
        private readonly RateLimiterFactory $apiLimiter,
        private readonly LoggerInterface $logger
    ) {
    }

    #[Route('/shipments', name: 'create_shipment', methods: ['POST'])]
    #[IsGranted('ROLE_API_USER')]
    #[OA\Post(
        path: '/api/v1/courier/shipments',
        summary: 'Create new shipment',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: new Model(type: ShipmentRequestDto::class))
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Shipment created successfully',
                content: new OA\JsonContent(
                    properties: [
                        'success' => new OA\Property(property: 'success', type: 'boolean', example: true),
                        'data' => new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                'id' => new OA\Property(property: 'id', type: 'string', example: 'SHP123456'),
                                'tracking_number' => new OA\Property(property: 'tracking_number', type: 'string', example: '123456789012'),
                                'status' => new OA\Property(property: 'status', type: 'string', example: 'created'),
                                'courier' => new OA\Property(property: 'courier', type: 'string', example: 'inpost'),
                                'service_type' => new OA\Property(property: 'service_type', type: 'string', example: 'standard'),
                                'estimated_delivery' => new OA\Property(property: 'estimated_delivery', type: 'string', format: 'date', example: '2024-01-15'),
                                'label_url' => new OA\Property(property: 'label_url', type: 'string', example: '/api/v1/courier/shipments/SHP123456/label'),
                                'created_at' => new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2024-01-10T10:30:00Z')
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(response: 400, description: 'Invalid request data'),
            new OA\Response(response: 429, description: 'Rate limit exceeded'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function createShipment(Request $request): JsonResponse
    {
        // Rate limiting
        $limiter = $this->apiLimiter->create($request->getClientIp());
        if (false === $limiter->consume(1)->isAccepted()) {
            return $this->json(['error' => 'Rate limit exceeded'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        try {
            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return $this->json(['error' => 'Invalid JSON payload'], Response::HTTP_BAD_REQUEST);
            }

            // Validate required courier parameter
            if (empty($data['courier'])) {
                return $this->json(['error' => 'Missing required field: courier'], Response::HTTP_BAD_REQUEST);
            }

            // Create and validate DTO
            $shipmentRequest = ShipmentRequestDto::fromArray($data);
            $errors = $this->validator->validate($shipmentRequest);

            if (count($errors) > 0) {
                $errorMessages = [];
                foreach ($errors as $error) {
                    $errorMessages[$error->getPropertyPath()] = $error->getMessage();
                }
                return $this->json(['errors' => $errorMessages], Response::HTTP_BAD_REQUEST);
            }

            // Get courier service
            $courierService = $this->courierManager->getService($data['courier']);
            if (!$courierService) {
                return $this->json(['error' => 'Unsupported courier service'], Response::HTTP_BAD_REQUEST);
            }

            // Create shipment
            $response = $courierService->createShipment($shipmentRequest);

            $this->logger->info('Shipment created successfully', [
                'shipment_id' => $response->getId(),
                'courier' => $data['courier'],
                'tracking_number' => $response->getTrackingNumber()
            ]);

            return $this->json([
                'success' => true,
                'data' => [
                    'id' => $response->getId(),
                    'tracking_number' => $response->getTrackingNumber(),
                    'status' => $response->getStatus(),
                    'courier' => $data['courier'],
                    'service_type' => $response->getServiceType(),
                    'estimated_delivery' => $response->getEstimatedDelivery()?->format('Y-m-d'),
                    'label_url' => $this->generateUrl('api_v1_courier_get_label', ['id' => $response->getId()]),
                    'created_at' => $response->getCreatedAt()->format('c')
                ]
            ], Response::HTTP_CREATED);

        } catch (CourierException $e) {
            $this->logger->error('Courier error in createShipment', [
                'error' => $e->getMessage(),
                'courier' => $data['courier'] ?? 'unknown'
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Shipment creation failed',
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in createShipment', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Internal server error'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/shipments/{id}', name: 'get_shipment', methods: ['GET'])]
    #[IsGranted('ROLE_API_USER')]
    #[OA\Get(
        path: '/api/v1/courier/shipments/{id}',
        summary: 'Get shipment details',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))
        ],
        responses: [
            new OA\Response(response: 200, description: 'Shipment details'),
            new OA\Response(response: 404, description: 'Shipment not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function getShipment(string $id, Request $request): JsonResponse
    {
        try {
            $courier = $request->query->get('courier');
            if (!$courier) {
                return $this->json(['error' => 'Missing courier parameter'], Response::HTTP_BAD_REQUEST);
            }

            $courierService = $this->courierManager->getService($courier);
            if (!$courierService) {
                return $this->json(['error' => 'Unsupported courier service'], Response::HTTP_BAD_REQUEST);
            }

            // In real implementation, you would fetch from database
            // For now, returning mock data
            return $this->json([
                'success' => true,
                'data' => [
                    'id' => $id,
                    'status' => 'in_transit',
                    'courier' => $courier,
                    'created_at' => '2024-01-10T10:30:00Z',
                    'updated_at' => '2024-01-11T14:20:00Z'
                ]
            ]);

        } catch (CourierException $e) {
            return $this->json([
                'success' => false,
                'error' => 'Failed to get shipment',
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in getShipment', [
                'shipment_id' => $id,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Internal server error'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/tracking/{number}', name: 'track_shipment', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/courier/tracking/{number}',
        summary: 'Track shipment by tracking number',
        parameters: [
            new OA\Parameter(name: 'number', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'courier', in: 'query', required: true, schema: new OA\Schema(type: 'string'))
        ],
        responses: [
            new OA\Response(response: 200, description: 'Tracking information'),
            new OA\Response(response: 404, description: 'Tracking number not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function trackShipment(string $number, Request $request): JsonResponse
    {
        try {
            $courier = $request->query->get('courier');
            if (!$courier) {
                return $this->json(['error' => 'Missing courier parameter'], Response::HTTP_BAD_REQUEST);
            }

            $courierService = $this->courierManager->getService($courier);
            if (!$courierService) {
                return $this->json(['error' => 'Unsupported courier service'], Response::HTTP_BAD_REQUEST);
            }

            $tracking = $courierService->trackShipment($number);

            return $this->json([
                'success' => true,
                'data' => [
                    'tracking_number' => $tracking->getTrackingNumber(),
                    'status' => $tracking->getStatus(),
                    'status_description' => $tracking->getStatusDescription(),
                    'events' => array_map(fn($event) => [
                        'timestamp' => $event->getTimestamp()->format('c'),
                        'status' => $event->getStatus(),
                        'description' => $event->getDescription(),
                        'location' => $event->getLocation()
                    ], $tracking->getEvents()),
                    'estimated_delivery' => $tracking->getEstimatedDelivery()?->format('Y-m-d'),
                    'updated_at' => $tracking->getUpdatedAt()->format('c')
                ]
            ]);

        } catch (CourierException $e) {
            return $this->json([
                'success' => false,
                'error' => 'Tracking failed',
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in trackShipment', [
                'tracking_number' => $number,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Internal server error'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/pickup-points', name: 'get_pickup_points', methods: ['GET'])]
    #[OA\Get(
        path: '/api/v1/courier/pickup-points',
        summary: 'Get available pickup points',
        parameters: [
            new OA\Parameter(name: 'courier', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'postal_code', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'city', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 50, maximum: 100))
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of pickup points'),
            new OA\Response(response: 400, description: 'Invalid parameters'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function getPickupPoints(Request $request): JsonResponse
    {
        try {
            $courier = $request->query->get('courier');
            if (!$courier) {
                return $this->json(['error' => 'Missing courier parameter'], Response::HTTP_BAD_REQUEST);
            }

            $courierService = $this->courierManager->getService($courier);
            if (!$courierService) {
                return $this->json(['error' => 'Unsupported courier service'], Response::HTTP_BAD_REQUEST);
            }

            $criteria = array_filter([
                'postal_code' => $request->query->get('postal_code'),
                'city' => $request->query->get('city'),
                'location' => $request->query->get('location')
            ]);

            $limit = min((int) $request->query->get('limit', 50), 100);

            $points = $courierService->getPickupPoints($criteria, $limit);

            return $this->json([
                'success' => true,
                'data' => array_map(fn($point) => [
                    'id' => $point->getId(),
                    'name' => $point->getName(),
                    'address' => [
                        'street' => $point->getStreet(),
                        'city' => $point->getCity(),
                        'postal_code' => $point->getPostalCode(),
                        'country' => $point->getCountry()
                    ],
                    'coordinates' => [
                        'latitude' => $point->getLatitude(),
                        'longitude' => $point->getLongitude()
                    ],
                    'opening_hours' => array_map(fn($hours) => [
                        'day' => $hours->getDay(),
                        'open' => $hours->getOpenTime(),
                        'close' => $hours->getCloseTime()
                    ], $point->getOpeningHours()),
                    'services' => $point->getServices(),
                    'distance' => $point->getDistance()
                ], $points),
                'count' => count($points),
                'limit' => $limit
            ]);

        } catch (CourierException $e) {
            return $this->json([
                'success' => false,
                'error' => 'Failed to get pickup points',
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in getPickupPoints', [
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Internal server error'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/pickup-schedule', name: 'schedule_pickup', methods: ['POST'])]
    #[IsGranted('ROLE_API_USER')]
    #[OA\Post(
        path: '/api/v1/courier/pickup-schedule',
        summary: 'Schedule pickup for shipments',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: new Model(type: PickupScheduleDto::class))
        ),
        responses: [
            new OA\Response(response: 201, description: 'Pickup scheduled successfully'),
            new OA\Response(response: 400, description: 'Invalid request data'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function schedulePickup(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return $this->json(['error' => 'Invalid JSON payload'], Response::HTTP_BAD_REQUEST);
            }

            if (empty($data['courier'])) {
                return $this->json(['error' => 'Missing required field: courier'], Response::HTTP_BAD_REQUEST);
            }

            $courierService = $this->courierManager->getService($data['courier']);
            if (!$courierService) {
                return $this->json(['error' => 'Unsupported courier service'], Response::HTTP_BAD_REQUEST);
            }

            $scheduleDto = PickupScheduleDto::fromArray($data);
            $errors = $this->validator->validate($scheduleDto);

            if (count($errors) > 0) {
                $errorMessages = [];
                foreach ($errors as $error) {
                    $errorMessages[$error->getPropertyPath()] = $error->getMessage();
                }
                return $this->json(['errors' => $errorMessages], Response::HTTP_BAD_REQUEST);
            }

            $pickupId = $courierService->schedulePickup($scheduleDto);

            return $this->json([
                'success' => true,
                'data' => [
                    'pickup_id' => $pickupId,
                    'status' => 'scheduled',
                    'pickup_date' => $scheduleDto->getPickupDate()->format('Y-m-d'),
                    'time_window' => [
                        'from' => $scheduleDto->getTimeFrom(),
                        'to' => $scheduleDto->getTimeTo()
                    ]
                ]
            ], Response::HTTP_CREATED);

        } catch (CourierException $e) {
            return $this->json([
                'success' => false,
                'error' => 'Pickup scheduling failed',
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in schedulePickup', [
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Internal server error'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/rates', name: 'calculate_rates', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v1/courier/rates',
        summary: 'Calculate shipping rates',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    'courier' => new OA\Property(property: 'courier', type: 'string', example: 'inpost'),
                    'from_postal_code' => new OA\Property(property: 'from_postal_code', type: 'string', example: '00-001'),
                    'to_postal_code' => new OA\Property(property: 'to_postal_code', type: 'string', example: '80-001'),
                    'weight' => new OA\Property(property: 'weight', type: 'number', format: 'float', example: 1.5),
                    'dimensions' => new OA\Property(
                        property: 'dimensions',
                        type: 'object',
                        properties: [
                            'length' => new OA\Property(property: 'length', type: 'number', example: 20),
                            'width' => new OA\Property(property: 'width', type: 'number', example: 15),
                            'height' => new OA\Property(property: 'height', type: 'number', example: 10)
                        ]
                    ),
                    'service_types' => new OA\Property(
                        property: 'service_types',
                        type: 'array',
                        items: new OA\Items(type: 'string'),
                        example: ['standard', 'express']
                    )
                ],
                required: ['courier', 'from_postal_code', 'to_postal_code', 'weight', 'dimensions']
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Calculated rates'),
            new OA\Response(response: 400, description: 'Invalid parameters'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function calculateRates(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!$data) {
                return $this->json(['error' => 'Invalid JSON payload'], Response::HTTP_BAD_REQUEST);
            }

            // Validate required fields
            $requiredFields = ['courier', 'from_postal_code', 'to_postal_code', 'weight', 'dimensions'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    return $this->json(['error' => "Missing required field: {$field}"], Response::HTTP_BAD_REQUEST);
                }
            }

            $courierService = $this->courierManager->getService($data['courier']);
            if (!$courierService) {
                return $this->json(['error' => 'Unsupported courier service'], Response::HTTP_BAD_REQUEST);
            }

            // Mock rate calculation - in real implementation, this would call courier API
            $serviceTypes = $data['service_types'] ?? ['standard', 'express'];
            $rates = [];

            foreach ($serviceTypes as $service) {
                $baseRate = match($service) {
                    'standard' => 15.99,
                    'express' => 24.99,
                    'next_day' => 39.99,
                    default => 19.99
                };

                $weightSurcharge = max(0, $data['weight'] - 1) * 2.50;

                $rates[] = [
                    'service_type' => $service,
                    'price' => $baseRate + $weightSurcharge,
                    'currency' => 'PLN',
                    'delivery_time' => match($service) {
                        'standard' => '2-3 business days',
                        'express' => '1-2 business days',
                        'next_day' => 'Next business day',
                        default => '2-4 business days'
                    },
                    'available' => true
                ];
            }

            return $this->json([
                'success' => true,
                'data' => [
                    'rates' => $rates,
                    'calculation_date' => (new \DateTime())->format('c'),
                    'valid_until' => (new \DateTime('+1 hour'))->format('c')
                ]
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in calculateRates', [
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Internal server error'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/shipments/{id}/label', name: 'get_label', methods: ['GET'])]
    #[IsGranted('ROLE_API_USER')]
    #[OA\Get(
        path: '/api/v1/courier/shipments/{id}/label',
        summary: 'Download shipment label',
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'courier', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'format', in: 'query', schema: new OA\Schema(type: 'string', enum: ['pdf', 'zpl', 'png'], default: 'pdf'))
        ],
        responses: [
            new OA\Response(response: 200, description: 'Label file', content: new OA\MediaType(mediaType: 'application/pdf')),
            new OA\Response(response: 404, description: 'Shipment not found'),
            new OA\Response(response: 500, description: 'Internal server error')
        ]
    )]
    public function getLabel(string $id, Request $request): Response
    {
        try {
            $courier = $request->query->get('courier');
            if (!$courier) {
                return $this->json(['error' => 'Missing courier parameter'], Response::HTTP_BAD_REQUEST);
            }

            $format = $request->query->get('format', 'pdf');
            if (!in_array($format, ['pdf', 'zpl', 'png'])) {
                return $this->json(['error' => 'Unsupported format'], Response::HTTP_BAD_REQUEST);
            }

            $courierService = $this->courierManager->getService($courier);
            if (!$courierService) {
                return $this->json(['error' => 'Unsupported courier service'], Response::HTTP_BAD_REQUEST);
            }

            $label = $courierService->generateLabel($id, $format);

            $contentType = match($format) {
                'pdf' => 'application/pdf',
                'png' => 'image/png',
                'zpl' => 'text/plain',
                default => 'application/octet-stream'
            };

            return new Response($label->getContent(), Response::HTTP_OK, [
                'Content-Type' => $contentType,
                'Content-Disposition' => sprintf('attachment; filename="%s-label-%s.%s"', $courier, $id, $format),
                'Content-Length' => strlen($label->getContent())
            ]);

        } catch (CourierException $e) {
            return $this->json([
                'success' => false,
                'error' => 'Failed to get label',
                'message' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);

        } catch (\Exception $e) {
            $this->logger->error('Unexpected error in getLabel', [
                'shipment_id' => $id,
                'error' => $e->getMessage()
            ]);

            return $this->json([
                'success' => false,
                'error' => 'Internal server error'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}