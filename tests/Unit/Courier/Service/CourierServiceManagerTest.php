<?php

declare(strict_types=1);

namespace App\Tests\Unit\Courier\Service;

use App\Courier\DTO\ShipmentRequestDto;
use App\Courier\Enum\{CourierType, ServiceType};
use App\Courier\Exception\ShipmentException;
use App\Courier\Service\CourierServiceFactory;
use App\Courier\Service\CourierServiceManager;
use App\Courier\Service\InPostService;
use App\Repository\CourierConfigurationRepository;
use App\Domain\Courier\Service\CircuitBreakerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;

/**
 * Unit tests for CourierServiceManager
 */
class CourierServiceManagerTest extends TestCase
{
    private CourierServiceFactory|MockObject $courierFactory;
    private CourierConfigurationRepository|MockObject $configRepository;
    private EntityManagerInterface|MockObject $entityManager;
    private CircuitBreakerService|MockObject $circuitBreaker;
    private EventDispatcherInterface|MockObject $eventDispatcher;
    private ValidatorInterface|MockObject $validator;
    private LoggerInterface|MockObject $logger;
    private CourierServiceManager $manager;

    protected function setUp(): void
    {
        $this->courierFactory = $this->createMock(CourierServiceFactory::class);
        $this->configRepository = $this->createMock(CourierConfigurationRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->circuitBreaker = $this->createMock(CircuitBreakerService::class);
        $this->eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $this->validator = $this->createMock(ValidatorInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->manager = new CourierServiceManager(
            $this->courierFactory,
            $this->configRepository,
            $this->entityManager,
            $this->circuitBreaker,
            $this->eventDispatcher,
            $this->validator,
            $this->logger
        );
    }

    public function testCreateShipmentWithPreferredCourier(): void
    {
        // Arrange
        $request = $this->createShipmentRequest();
        $inpostService = $this->createMock(InPostService::class);

        $this->courierFactory
            ->expects($this->once())
            ->method('createService')
            ->with(CourierType::INPOST)
            ->willReturn($inpostService);

        $inpostService
            ->expects($this->once())
            ->method('testConnection')
            ->willReturn(true);

        $expectedResponse = $this->createShipmentResponse();
        $inpostService
            ->expects($this->once())
            ->method('createShipment')
            ->with($request)
            ->willReturn($expectedResponse);

        // Act
        $result = $this->manager->createShipment($request, CourierType::INPOST, false);

        // Assert
        $this->assertSame($expectedResponse, $result);
    }

    public function testCreateShipmentWithFallback(): void
    {
        // Arrange
        $request = $this->createShipmentRequest();

        $this->courierFactory
            ->method('getAvailableCouriers')
            ->willReturn([CourierType::INPOST, CourierType::DPD]);

        $inpostService = $this->createMock(InPostService::class);
        $inpostService->method('getSupportedServiceTypes')->willReturn([ServiceType::STANDARD]);
        $inpostService->method('testConnection')->willReturn(false);

        $this->courierFactory
            ->method('createService')
            ->willReturnMap([
                [CourierType::INPOST, $inpostService],
            ]);

        $this->logger
            ->expects($this->once())
            ->method('warning');

        // Act & Assert
        $this->expectException(ShipmentException::class);
        $this->manager->createShipment($request, null, true);
    }

    public function testGetAvailableCouriersForService(): void
    {
        // Arrange
        $serviceType = ServiceType::STANDARD;

        $this->courierFactory
            ->method('getAvailableCouriers')
            ->willReturn([CourierType::INPOST]);

        $inpostService = $this->createMock(InPostService::class);
        $inpostService
            ->method('getSupportedServiceTypes')
            ->willReturn([ServiceType::STANDARD, ServiceType::EXPRESS]);

        $this->courierFactory
            ->method('createService')
            ->with(CourierType::INPOST)
            ->willReturn($inpostService);

        // Act
        $result = $this->manager->getAvailableCouriersForService($serviceType);

        // Assert
        $this->assertEquals([CourierType::INPOST], $result);
    }

    private function createShipmentRequest(): ShipmentRequestDto
    {
        return new ShipmentRequestDto(
            senderName: 'Test Sender',
            senderEmail: 'sender@test.com',
            senderPhone: '+48123456789',
            senderStreet: 'Test Street 1',
            senderCity: 'Warsaw',
            senderPostalCode: '00-001',
            senderCountry: 'PL',
            recipientName: 'Test Recipient',
            recipientEmail: 'recipient@test.com',
            recipientPhone: '+48987654321',
            recipientStreet: 'Test Street 2',
            recipientCity: 'Krakow',
            recipientPostalCode: '30-001',
            recipientCountry: 'PL',
            serviceType: ServiceType::STANDARD,
            weight: 1.0,
            length: 20.0,
            width: 15.0,
            height: 10.0,
        );
    }

    private function createShipmentResponse(): \App\Courier\DTO\ShipmentResponseDto
    {
        return new \App\Courier\DTO\ShipmentResponseDto(
            shipmentId: 'TEST123',
            trackingNumber: 'TRK123456789',
            courierType: CourierType::INPOST,
            serviceType: ServiceType::STANDARD,
            status: \App\Courier\Enum\ShipmentStatus::CREATED,
            totalCost: 10.50,
            currency: 'PLN',
            createdAt: new \DateTimeImmutable(),
        );
    }
}