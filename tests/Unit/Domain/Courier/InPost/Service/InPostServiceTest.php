<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Courier\InPost\Service;

use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Domain\Courier\InPost\DTO\InPostShipmentRequestDTO;
use App\Domain\Courier\InPost\DTO\InPostShipmentResponseDTO;
use App\Domain\Courier\InPost\DTO\LockerDetailsDTO;
use App\Domain\Courier\InPost\Enum\InPostStatus;
use App\Domain\Courier\InPost\Enum\ParcelSize;
use App\Domain\Courier\InPost\Exception\InPostIntegrationException;
use App\Domain\Courier\InPost\Service\InPostService;
use App\Service\CourierSecretsService;
use App\Service\SecretsManagerService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Comprehensive Unit Tests for InPost Service
 *
 * Tests cover all CourierIntegrationInterface methods and InPost-specific functionality:
 * - Shipment creation with all validation scenarios
 * - Tracking with various status transitions
 * - Label generation in different formats
 * - Authentication and token management
 * - Error handling and retry logic
 * - Webhook processing
 * - Paczkomat operations
 * - Security validation
 */
class InPostServiceTest extends TestCase
{
    private HttpClientInterface|MockObject $httpClient;
    private SecretsManagerService|MockObject $secretManager;
    private CourierSecretsService|MockObject $courierSecretsService;
    private LoggerInterface|MockObject $logger;
    private EventDispatcherInterface|MockObject $eventDispatcher;
    private InPostService $inPostService;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->secretManager = $this->createMock(SecretsManagerService::class);
        $this->courierSecretsService = $this->createMock(CourierSecretsService::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->eventDispatcher = $this->createMock(EventDispatcherInterface::class);

        $this->inPostService = new InPostService(
            $this->httpClient,
            $this->secretManager,
            $this->courierSecretsService,
            $this->logger,
            $this->eventDispatcher,
            'sandbox'
        );
    }

    /**
     * @testdox It implements CourierIntegrationInterface correctly
     */
    public function testImplementsCourierInterface(): void
    {
        $this->assertInstanceOf(CourierIntegrationInterface::class, $this->inPostService);
    }

    /**
     * @testdox It creates shipment successfully with valid InPost request
     */
    public function testCreateInPostShipmentSuccess(): void
    {
        $this->mockApiKey('test-api-key');

        $request = $this->createInPostShipmentRequest();

        $mockResponse = $this->createMockResponse([
            'tracking_number' => 'INPOST123456789012345678',
            'id' => 'shipment-123',
            'status' => 'created',
            'calculated_charge_amount' => 15.50
        ]);

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with(
                'POST',
                'https://api-shipx-pl.easypack24.net/v1/shipments',
                $this->callback([$this, 'validateCreateShipmentRequest'])
            )
            ->willReturn($mockResponse);

        $result = $this->inPostService->createInPostShipment($request);

        $this->assertInstanceOf(InPostShipmentResponseDTO::class, $result);
        $this->assertEquals('INPOST123456789012345678', $result->trackingNumber);
        $this->assertEquals('shipment-123', $result->shipmentId);
        $this->assertEquals('created', $result->status);
        $this->assertEquals(15.50, $result->totalAmount);
    }

    /**
     * @testdox It converts generic shipment request to InPost format
     */
    public function testCreateShipmentWithGenericRequest(): void
    {
        $this->mockApiKey('test-api-key');

        $genericRequest = new ShipmentRequestDTO();
        $genericRequest->senderName = 'Test Sender';
        $genericRequest->senderEmail = 'sender@test.com';
        $genericRequest->senderAddress = 'ul. Testowa 1, Warsaw';
        $genericRequest->recipientName = 'Test Recipient';
        $genericRequest->recipientEmail = 'recipient@test.com';
        $genericRequest->recipientAddress = 'Test Street 123, New York';
        $genericRequest->weight = 1.5;
        $genericRequest->serviceType = 'standard';

        $mockResponse = $this->createMockResponse([
            'tracking_number' => 'INPOST123456789012345678',
            'id' => 'shipment-123',
            'status' => 'created'
        ]);

        $this->httpClient->method('request')->willReturn($mockResponse);

        $result = $this->inPostService->createShipment($genericRequest);

        $this->assertInstanceOf(ShipmentResponseDTO::class, $result);
        $this->assertEquals('INPOST123456789012345678', $result->trackingNumber);
    }

    /**
     * @testdox It validates shipment request properly
     * @dataProvider invalidShipmentRequestProvider
     */
    public function testValidatesShipmentRequest(array $requestData, string $expectedError): void
    {
        $this->mockApiKey('test-api-key');

        $request = InPostShipmentRequestDTO::fromArray($requestData);

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage($expectedError);

        $this->inPostService->createInPostShipment($request);
    }

    public static function invalidShipmentRequestProvider(): array
    {
        return [
            'invalid sender postal code' => [
                [
                    'senderName' => 'Test',
                    'senderEmail' => 'test@test.com',
                    'senderPhone' => '+48123456789',
                    'senderAddress' => 'Test',
                    'senderPostalCode' => 'INVALID',
                    'recipientName' => 'Test',
                    'recipientEmail' => 'test@test.com',
                    'recipientPhone' => '+48123456789',
                    'recipientAddress' => 'Test',
                    'recipientPostalCode' => '00-001',
                    'weight' => 1.0,
                    'parcelSize' => 'small'
                ],
                'Invalid postal code format'
            ],
            'invalid phone number' => [
                [
                    'senderName' => 'Test',
                    'senderEmail' => 'test@test.com',
                    'senderPhone' => '+48123456789',
                    'senderAddress' => 'Test',
                    'senderPostalCode' => '00-001',
                    'recipientName' => 'Test',
                    'recipientEmail' => 'test@test.com',
                    'recipientPhone' => 'INVALID',
                    'recipientAddress' => 'Test',
                    'recipientPostalCode' => '00-001',
                    'weight' => 1.0,
                    'parcelSize' => 'small'
                ],
                'Invalid phone number format'
            ],
            'invalid paczkomat code' => [
                [
                    'senderName' => 'Test',
                    'senderEmail' => 'test@test.com',
                    'senderPhone' => '+48123456789',
                    'senderAddress' => 'Test',
                    'senderPostalCode' => '00-001',
                    'recipientName' => 'Test',
                    'recipientEmail' => 'test@test.com',
                    'recipientPhone' => '+48123456789',
                    'recipientAddress' => 'Test',
                    'recipientPostalCode' => '00-001',
                    'targetPaczkomat' => 'INVALID',
                    'weight' => 1.0,
                    'parcelSize' => 'small'
                ],
                'Invalid Paczkomat code'
            ]
        ];
    }

    /**
     * @testdox It retrieves tracking details successfully
     */
    public function testGetTrackingDetailsSuccess(): void
    {
        $this->mockApiKey('test-api-key');

        $trackingNumber = 'INPOST123456789012345678';

        $mockResponse = $this->createMockResponse([
            'status' => 'delivered',
            'estimated_delivery_date' => '2024-01-15T10:00:00Z',
            'delivered_at' => '2024-01-14T15:30:00Z',
            'tracking' => [
                [
                    'datetime' => '2024-01-14T15:30:00Z',
                    'status' => 'delivered',
                    'description' => 'Package delivered to recipient',
                    'location' => 'WAR01A'
                ],
                [
                    'datetime' => '2024-01-14T10:15:00Z',
                    'status' => 'out_for_delivery',
                    'description' => 'Package out for delivery',
                    'location' => 'Warsaw Distribution Center'
                ]
            ],
            'receiver' => [
                'name' => 'John Doe',
                'phone' => '+48123456789'
            ],
            'service' => 'paczkomat',
            'custom_attributes' => [
                'target_point' => 'WAR01A'
            ]
        ]);

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with('GET', "https://api-shipx-pl.easypack24.net/v1/shipments/{$trackingNumber}")
            ->willReturn($mockResponse);

        $result = $this->inPostService->getTrackingDetails($trackingNumber);

        $this->assertInstanceOf(TrackingDetailsDTO::class, $result);
        $this->assertEquals($trackingNumber, $result->trackingNumber);
        $this->assertEquals('delivered', $result->status);
        $this->assertEquals('John Doe', $result->recipientName);
        $this->assertEquals('+48123456789', $result->recipientPhone);
        $this->assertEquals('WAR01A', $result->lockerName);
        $this->assertCount(2, $result->events);
    }

    /**
     * @testdox It generates PDF labels successfully
     */
    public function testGenerateLabelSuccess(): void
    {
        $this->mockApiKey('test-api-key');

        $trackingNumber = 'INPOST123456789012345678';
        $labelContent = 'PDF_CONTENT_HERE';

        $mockResponse = $this->createMock(ResponseInterface::class);
        $mockResponse->method('getContent')->willReturn($labelContent);

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with(
                'GET',
                "https://api-shipx-pl.easypack24.net/v1/shipments/{$trackingNumber}/label",
                [
                    'headers' => [
                        'Authorization' => 'Bearer test-api-key',
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                    ],
                    'query' => [
                        'format' => 'pdf',
                        'type' => 'normal',
                    ]
                ]
            )
            ->willReturn($mockResponse);

        $result = $this->inPostService->generateLabel($trackingNumber);

        $this->assertEquals(base64_encode($labelContent), $result);
    }

    /**
     * @testdox It generates ZPL labels successfully
     */
    public function testGenerateZplLabelSuccess(): void
    {
        $this->mockApiKey('test-api-key');

        $trackingNumber = 'INPOST123456789012345678';
        $labelContent = '^XA^FO50,50^A0N,50,50^FDTest Label^FS^XZ';

        $mockResponse = $this->createMock(ResponseInterface::class);
        $mockResponse->method('getContent')->willReturn($labelContent);

        $this->httpClient->method('request')->willReturn($mockResponse);

        $result = $this->inPostService->generateInPostLabel($trackingNumber, 'zpl');

        $this->assertEquals(base64_encode($labelContent), $result);
    }

    /**
     * @testdox It validates tracking numbers correctly
     * @dataProvider trackingNumberProvider
     */
    public function testValidateTrackingNumber(string $trackingNumber, bool $expected): void
    {
        $result = $this->inPostService->validateTrackingNumber($trackingNumber);
        $this->assertEquals($expected, $result);
    }

    public static function trackingNumberProvider(): array
    {
        return [
            'valid 24-char alphanumeric' => ['INPOST123456789012345678', true],
            'invalid too short' => ['INPOST123', false],
            'invalid too long' => ['INPOST1234567890123456789', false],
            'invalid non-alphanumeric' => ['INPOST123456789012345-!', false],
            'empty string' => ['', false],
        ];
    }

    /**
     * @testdox It validates Polish postal codes correctly
     * @dataProvider polishPostalCodeProvider
     */
    public function testValidatePolishPostalCode(string $postalCode, bool $expected): void
    {
        $result = $this->inPostService->validatePolishPostalCode($postalCode);
        $this->assertEquals($expected, $result);
    }

    public static function polishPostalCodeProvider(): array
    {
        return [
            'valid format' => ['00-001', true],
            'valid high number' => ['99-999', true],
            'invalid no dash' => ['00001', false],
            'invalid wrong format' => ['0-001', false],
            'invalid letters' => ['AA-001', false],
            'empty' => ['', false],
        ];
    }

    /**
     * @testdox It validates Paczkomat codes correctly
     * @dataProvider paczkomatCodeProvider
     */
    public function testValidatePaczkomatCode(string $code, bool $expected): void
    {
        $result = $this->inPostService->validatePaczkomatCode($code);
        $this->assertEquals($expected, $result);
    }

    public static function paczkomatCodeProvider(): array
    {
        return [
            'valid format WAR01' => ['WAR01', true],
            'valid format with suffix' => ['WAR01A', true],
            'valid long number' => ['WAR1234', true],
            'invalid too short' => ['WA1', false],
            'invalid numbers first' => ['123WAR', false],
            'invalid lowercase' => ['war01', false],
            'empty' => ['', false],
        ];
    }

    /**
     * @testdox It finds nearby Paczkomaty successfully
     */
    public function testFindNearbyPaczkomaty(): void
    {
        $latitude = 52.2297;  // Warsaw
        $longitude = 21.0122;

        $mockResponse = $this->createMockResponse([
            'items' => [
                [
                    'name' => 'WAR01A',
                    'location' => [
                        'latitude' => 52.2300,
                        'longitude' => 21.0125
                    ],
                    'address' => [
                        'line1' => 'ul. Testowa 1',
                        'post_code' => '00-001',
                        'city' => 'Warsaw'
                    ],
                    'opening_hours' => '24/7',
                    'status' => 'Operating'
                ]
            ]
        ]);

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with(
                'GET',
                'https://geowidget.easypack24.net/v1/points',
                [
                    'headers' => ['Accept' => 'application/json'],
                    'query' => [
                        'relative_point' => '52.2297,21.0122',
                        'max_distance' => 5000,
                        'max_results' => 50,
                        'type' => 'paczkomat',
                    ]
                ]
            )
            ->willReturn($mockResponse);

        $result = $this->inPostService->findNearbyPaczkomaty($latitude, $longitude, 5);

        $this->assertIsArray($result);
        $this->assertCount(1, $result);
        $this->assertInstanceOf(LockerDetailsDTO::class, $result[0]);
    }

    /**
     * @testdox It cancels shipments successfully when allowed
     */
    public function testCancelShipmentSuccess(): void
    {
        $this->mockApiKey('test-api-key');

        $trackingNumber = 'INPOST123456789012345678';

        // Mock tracking details showing cancellable status
        $trackingResponse = $this->createMockResponse([
            'status' => 'created'
        ]);

        // Mock successful cancellation
        $cancelResponse = $this->createMock(ResponseInterface::class);
        $cancelResponse->method('getStatusCode')->willReturn(200);

        $this->httpClient
            ->expects($this->exactly(2))
            ->method('request')
            ->willReturnCallback(function ($method, $url) use ($trackingResponse, $cancelResponse) {
                if (str_contains($url, '/shipments/' . $trackingNumber) && $method === 'GET') {
                    return $trackingResponse;
                }
                if (str_contains($url, '/shipments/' . $trackingNumber) && $method === 'DELETE') {
                    return $cancelResponse;
                }
                return $this->createMock(ResponseInterface::class);
            });

        $result = $this->inPostService->cancelShipment($trackingNumber);

        $this->assertTrue($result);
    }

    /**
     * @testdox It prevents cancellation of delivered shipments
     */
    public function testCancelShipmentPreventsCancellingDelivered(): void
    {
        $this->mockApiKey('test-api-key');

        $trackingNumber = 'INPOST123456789012345678';

        // Mock tracking details showing delivered status
        $trackingResponse = $this->createMockResponse([
            'status' => 'delivered'
        ]);

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->willReturn($trackingResponse);

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage('already dispatched');

        $this->inPostService->cancelShipment($trackingNumber);
    }

    /**
     * @testdox It processes webhooks correctly
     * @dataProvider webhookPayloadProvider
     */
    public function testProcessWebhook(array $payload, bool $expectedResult): void
    {
        $result = $this->inPostService->processWebhook($payload);
        $this->assertEquals($expectedResult, $result);
    }

    public static function webhookPayloadProvider(): array
    {
        return [
            'valid payload' => [
                [
                    'tracking_number' => 'INPOST123456789012345678',
                    'status' => 'delivered',
                    'location' => 'WAR01A',
                    'timestamp' => '2024-01-15T10:00:00Z'
                ],
                true
            ],
            'missing tracking number' => [
                [
                    'status' => 'delivered',
                    'location' => 'WAR01A'
                ],
                false
            ],
            'missing status' => [
                [
                    'tracking_number' => 'INPOST123456789012345678',
                    'location' => 'WAR01A'
                ],
                false
            ]
        ];
    }

    /**
     * @testdox It handles authentication failures properly
     */
    public function testHandlesAuthenticationFailure(): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn(null);

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage('Authentication failed');

        $request = $this->createInPostShipmentRequest();
        $this->inPostService->createInPostShipment($request);
    }

    /**
     * @testdox It handles rate limiting properly
     */
    public function testHandlesRateLimit(): void
    {
        $this->mockApiKey('test-api-key');

        $mockResponse = $this->createMock(ResponseInterface::class);
        $mockResponse->method('getStatusCode')->willReturn(429);
        $mockResponse->method('getHeaders')->willReturn(['retry-after' => ['60']]);

        $this->httpClient->method('request')->willReturn($mockResponse);

        $this->expectException(InPostIntegrationException::class);
        $this->expectExceptionMessage('rate limit');

        $request = $this->createInPostShipmentRequest();
        $this->inPostService->createInPostShipment($request);
    }

    /**
     * @testdox It implements retry logic correctly
     */
    public function testRetryLogic(): void
    {
        $this->mockApiKey('test-api-key');

        $failureResponse = $this->createMock(ResponseInterface::class);
        $failureResponse->method('getStatusCode')->willReturn(500);

        $successResponse = $this->createMockResponse([
            'tracking_number' => 'INPOST123456789012345678',
            'id' => 'shipment-123',
            'status' => 'created'
        ]);

        $this->httpClient
            ->expects($this->exactly(2))
            ->method('request')
            ->willReturnOnConsecutiveCalls($failureResponse, $successResponse);

        $request = $this->createInPostShipmentRequest();
        $result = $this->inPostService->createInPostShipment($request);

        $this->assertInstanceOf(InPostShipmentResponseDTO::class, $result);
    }

    /**
     * @testdox It calculates shipment costs correctly
     */
    public function testGetShipmentCost(): void
    {
        $this->mockApiKey('test-api-key');

        $request = $this->createInPostShipmentRequest();

        $mockResponse = $this->createMockResponse([
            'calculated_charge_amount' => 25.75
        ]);

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with('POST', 'https://api-shipx-pl.easypack24.net/v1/shipments/calculate')
            ->willReturn($mockResponse);

        $result = $this->inPostService->getShipmentCost($request);

        $this->assertEquals(25.75, $result);
    }

    // Helper methods

    private function mockApiKey(string $apiKey): void
    {
        $this->courierSecretsService
            ->method('getInpostApiKey')
            ->willReturn($apiKey);
    }

    private function createMockResponse(array $data): ResponseInterface
    {
        $response = $this->createMock(ResponseInterface::class);
        $response->method('toArray')->willReturn($data);
        $response->method('getStatusCode')->willReturn(200);
        return $response;
    }

    private function createInPostShipmentRequest(): InPostShipmentRequestDTO
    {
        return InPostShipmentRequestDTO::fromArray([
            'senderName' => 'Test Sender',
            'senderEmail' => 'sender@test.com',
            'senderPhone' => '+48123456789',
            'senderAddress' => 'ul. Testowa 1',
            'senderPostalCode' => '00-001',
            'recipientName' => 'Test Recipient',
            'recipientEmail' => 'recipient@test.com',
            'recipientPhone' => '+48987654321',
            'recipientAddress' => 'ul. Odbiorcza 2',
            'recipientPostalCode' => '02-001',
            'targetPaczkomat' => 'WAR01A',
            'weight' => 1.5,
            'length' => 20,
            'width' => 15,
            'height' => 10,
            'parcelSize' => 'small',
            'deliveryMethod' => 'paczkomat',
            'codAmount' => null,
            'customerReference' => 'REF-123'
        ]);
    }

    public function validateCreateShipmentRequest(array $options): bool
    {
        $this->assertArrayHasKey('headers', $options);
        $this->assertArrayHasKey('json', $options);

        $headers = $options['headers'];
        $this->assertArrayHasKey('Authorization', $headers);
        $this->assertEquals('Bearer test-api-key', $headers['Authorization']);

        $payload = $options['json'];
        $this->assertArrayHasKey('receiver', $payload);
        $this->assertArrayHasKey('sender', $payload);
        $this->assertArrayHasKey('parcels', $payload);

        return true;
    }
}