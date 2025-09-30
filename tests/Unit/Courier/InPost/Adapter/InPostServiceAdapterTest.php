<?php

declare(strict_types=1);

namespace App\Tests\Unit\Courier\InPost\Adapter;

use App\Courier\InPost\Adapter\InPostServiceAdapter;
use App\Courier\InPost\Service\InPostService;
use App\Courier\InPost\Mapper\InPostShipmentMapper;
use App\Courier\InPost\DTO\ShipmentDTO;
use App\Courier\InPost\DTO\InPostShipmentRequestDTO;
use App\Courier\InPost\Exception\InPostApiException;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\ShipmentResponseDTO;
use App\Domain\Courier\DTO\TrackingDetailsDTO;
use App\Domain\Courier\Exception\CourierIntegrationException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;

class InPostServiceAdapterTest extends TestCase
{
    private InPostServiceAdapter $adapter;
    private MockObject $inpostService;
    private MockObject $mapper;
    private MockObject $logger;

    protected function setUp(): void
    {
        $this->inpostService = $this->createMock(InPostService::class);
        $this->mapper = $this->createMock(InPostShipmentMapper::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->adapter = new InPostServiceAdapter(
            $this->inpostService,
            $this->mapper,
            $this->logger
        );
    }

    public function testCreateShipmentSuccess(): void
    {
        // Arrange
        $shipmentRequest = ShipmentRequestDTO::fromArray([
            'senderName' => 'John Doe',
            'senderEmail' => 'john@example.com',
            'senderAddress' => 'Test Street 1',
            'senderPostalCode' => '00-001',
            'senderCity' => 'Warsaw',
            'senderCountryCode' => 'PL',
            'recipientName' => 'Jane Smith',
            'recipientEmail' => 'jane@example.com',
            'recipientAddress' => 'Test Avenue 2',
            'recipientPostalCode' => '00-002',
            'recipientCity' => 'Krakow',
            'recipientCountryCode' => 'PL',
            'weight' => 1.5,
            'serviceType' => 'standard'
        ]);

        $inpostShipmentDto = new ShipmentDTO(
            '624122000000000001',
            'created',
            new \DateTimeImmutable(),
            'WAW001',
            15.99
        );

        $expectedResponse = new ShipmentResponseDTO(
            trackingNumber: '624122000000000001',
            shipmentId: '624122000000000001',
            status: 'pending',
            totalCost: 15.99,
            currency: 'PLN'
        );

        $mockInPostRequest = $this->createMock(InPostShipmentRequestDTO::class);
        $mockInPostRequest->method('toApiArray')
            ->willReturn([
                'service' => 'inpost_locker_standard',
                'sender' => ['first_name' => 'John', 'last_name' => 'Doe'],
                'receiver' => ['first_name' => 'Jane', 'last_name' => 'Smith'],
                'parcels' => [['weight' => ['amount' => 1.5, 'unit' => 'kg']]]
            ]);

        // Expectations
        $this->mapper->expects($this->once())
            ->method('mapToInPostRequest')
            ->with($shipmentRequest)
            ->willReturn($mockInPostRequest);

        $this->inpostService->expects($this->once())
            ->method('createShipment')
            ->willReturn($inpostShipmentDto);

        $this->mapper->expects($this->once())
            ->method('mapToShipmentResponse')
            ->willReturn($expectedResponse);

        // Act
        $result = $this->adapter->createShipment($shipmentRequest);

        // Assert
        $this->assertInstanceOf(ShipmentResponseDTO::class, $result);
        $this->assertEquals('624122000000000001', $result->trackingNumber);
        $this->assertEquals('pending', $result->status);
    }

    public function testCreateShipmentThrowsExceptionOnApiError(): void
    {
        // Arrange
        $shipmentRequest = ShipmentRequestDTO::fromArray([
            'senderName' => 'John Doe',
            'senderEmail' => 'john@example.com',
            'senderAddress' => 'Test Street 1',
            'senderPostalCode' => '00-001',
            'senderCity' => 'Warsaw',
            'senderCountryCode' => 'PL',
            'recipientName' => 'Jane Smith',
            'recipientEmail' => 'jane@example.com',
            'recipientAddress' => 'Test Avenue 2',
            'recipientPostalCode' => '00-002',
            'recipientCity' => 'Krakow',
            'recipientCountryCode' => 'PL',
            'weight' => 1.5
        ]);

        $mockInPostRequest = $this->createMock(InPostShipmentRequestDTO::class);

        $this->mapper->expects($this->once())
            ->method('mapToInPostRequest')
            ->willReturn($mockInPostRequest);

        $this->inpostService->expects($this->once())
            ->method('createShipment')
            ->willThrowException(new InPostApiException('API Error'));

        // Expect & Act
        $this->expectException(CourierIntegrationException::class);
        $this->expectExceptionMessage('Failed to create InPost shipment: API Error');

        $this->adapter->createShipment($shipmentRequest);
    }

    public function testGetTrackingDetailsSuccess(): void
    {
        // Arrange
        $trackingNumber = '624122000000000001';
        $trackingData = [
            'tracking_number' => $trackingNumber,
            'status' => 'delivered',
            'tracking_details' => []
        ];

        $expectedDto = new TrackingDetailsDTO();
        $expectedDto->trackingNumber = $trackingNumber;
        $expectedDto->status = 'delivered';

        $this->inpostService->expects($this->once())
            ->method('trackByNumber')
            ->with($trackingNumber)
            ->willReturn($trackingData);

        $this->mapper->expects($this->once())
            ->method('mapToTrackingDetails')
            ->with($trackingData)
            ->willReturn($expectedDto);

        // Act
        $result = $this->adapter->getTrackingDetails($trackingNumber);

        // Assert
        $this->assertInstanceOf(TrackingDetailsDTO::class, $result);
        $this->assertEquals($trackingNumber, $result->trackingNumber);
        $this->assertEquals('delivered', $result->status);
    }

    public function testValidateTrackingNumberValid(): void
    {
        $validNumbers = [
            '624122000000000001',
            '624122000000000123456789',
            '605122000000000001',
            '606122000000000001',
            '607122000000000001',
            '620122000000000001'
        ];

        foreach ($validNumbers as $number) {
            $this->assertTrue(
                $this->adapter->validateTrackingNumber($number),
                "Expected tracking number '$number' to be valid"
            );
        }
    }

    public function testValidateTrackingNumberInvalid(): void
    {
        $invalidNumbers = [
            '123456789', // Too short
            '12345678901234567890123456789012345', // Too long
            '624122000000000001ABC!', // Contains special characters
            '999122000000000001', // Invalid prefix
            '',
            'abc'
        ];

        foreach ($invalidNumbers as $number) {
            $this->assertFalse(
                $this->adapter->validateTrackingNumber($number),
                "Expected tracking number '$number' to be invalid"
            );
        }
    }

    public function testGenerateTrackingNumber(): void
    {
        $trackingNumber = $this->adapter->generateTrackingNumber();

        $this->assertIsString($trackingNumber);
        $this->assertStringStartsWith('INPOST_', $trackingNumber);
        $this->assertStringEndsWith('_TEMP', $trackingNumber);
    }

    public function testGenerateLabel(): void
    {
        $trackingNumber = '624122000000000001';
        $labelUrl = 'https://api.inpost.pl/labels/test.pdf';

        $this->inpostService->expects($this->once())
            ->method('generateLabel')
            ->with($trackingNumber, 'pdf')
            ->willReturn($labelUrl);

        $result = $this->adapter->generateLabel($trackingNumber);

        $this->assertEquals($labelUrl, $result);
    }

    public function testProcessWebhookSuccess(): void
    {
        $payload = [
            'tracking_number' => '624122000000000001',
            'status' => 'delivered',
            'timestamp' => '2023-01-01T10:00:00Z'
        ];

        $result = $this->adapter->processWebhook($payload);

        $this->assertTrue($result);
    }

    public function testProcessWebhookInvalidPayload(): void
    {
        $payload = [
            'invalid' => 'data'
        ];

        $result = $this->adapter->processWebhook($payload);

        $this->assertFalse($result);
    }

}