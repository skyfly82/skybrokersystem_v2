<?php

declare(strict_types=1);

namespace App\Tests\Unit\Courier;

use App\Courier\Enum\CourierType;
use App\Courier\Service\CourierServiceFactory;
use App\Domain\Courier\Contracts\CourierIntegrationInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Test courier service implementations
 */
class CourierImplementationTest extends TestCase
{
    private CourierServiceFactory $factory;
    private ContainerInterface $container;
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->container = $this->createMock(ContainerInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->factory = new CourierServiceFactory($this->container, $this->logger);
    }

    /**
     * Test that all implemented courier services have valid class mappings
     */
    public function testImplementedCourierServiceClasses(): void
    {
        $implementedCouriers = [
            CourierType::DPD,
            CourierType::POCZTA_POLSKA,
            CourierType::GLS,
            CourierType::ORLEN_PACZKA,
            CourierType::POCZTEX,
            CourierType::UPS,
            CourierType::FEDEX,
            CourierType::TNT,
            CourierType::MEEST,
            CourierType::AMBRO,
            CourierType::BLISKAPACZKA,
        ];

        foreach ($implementedCouriers as $courierType) {
            $serviceClass = $courierType->getServiceClass();

            // Check that class exists
            $this->assertTrue(
                class_exists($serviceClass),
                "Service class {$serviceClass} for {$courierType->value} does not exist"
            );

            // Check that class implements proper interface
            $reflection = new \ReflectionClass($serviceClass);
            $this->assertTrue(
                $reflection->implementsInterface(CourierIntegrationInterface::class),
                "Service class {$serviceClass} does not implement CourierIntegrationInterface"
            );
        }
    }

    /**
     * Test courier types have proper display names
     */
    public function testCourierDisplayNames(): void
    {
        $courierTestCases = [
            [CourierType::DPD, 'DPD Poland'],
            [CourierType::POCZTA_POLSKA, 'Poczta Polska'],
            [CourierType::GLS, 'GLS Poland'],
            [CourierType::ORLEN_PACZKA, 'Orlen Paczka'],
            [CourierType::POCZTEX, 'Pocztex'],
            [CourierType::UPS, 'UPS'],
            [CourierType::FEDEX, 'FedEx'],
            [CourierType::TNT, 'TNT Express'],
            [CourierType::MEEST, 'Meest Express'],
            [CourierType::AMBRO, 'Ambro Express'],
            [CourierType::BLISKAPACZKA, 'Bliska Paczka'],
        ];

        foreach ($courierTestCases as [$courierType, $expectedDisplayName]) {
            $this->assertEquals(
                $expectedDisplayName,
                $courierType->getDisplayName(),
                "Display name mismatch for {$courierType->value}"
            );
        }
    }

    /**
     * Test courier categories
     */
    public function testCourierCategories(): void
    {
        $domesticCouriers = [
            CourierType::DPD,
            CourierType::POCZTA_POLSKA,
            CourierType::GLS,
            CourierType::ORLEN_PACZKA,
            CourierType::POCZTEX,
            CourierType::BLISKAPACZKA,
        ];

        $internationalCouriers = [
            CourierType::UPS,
            CourierType::FEDEX,
            CourierType::TNT,
        ];

        $regionalCouriers = [
            CourierType::MEEST,
        ];

        $expressCouriers = [
            CourierType::AMBRO,
        ];

        foreach ($domesticCouriers as $courier) {
            $this->assertEquals(
                \App\Courier\Enum\CourierCategory::DOMESTIC,
                $courier->getCategory(),
                "Courier {$courier->value} should be domestic"
            );
        }

        foreach ($internationalCouriers as $courier) {
            $this->assertEquals(
                \App\Courier\Enum\CourierCategory::INTERNATIONAL,
                $courier->getCategory(),
                "Courier {$courier->value} should be international"
            );
        }

        foreach ($regionalCouriers as $courier) {
            $this->assertEquals(
                \App\Courier\Enum\CourierCategory::REGIONAL,
                $courier->getCategory(),
                "Courier {$courier->value} should be regional"
            );
        }

        foreach ($expressCouriers as $courier) {
            $this->assertEquals(
                \App\Courier\Enum\CourierCategory::EXPRESS,
                $courier->getCategory(),
                "Courier {$courier->value} should be express"
            );
        }
    }

    /**
     * Test weight limits
     */
    public function testWeightLimits(): void
    {
        $weightLimitTestCases = [
            [CourierType::DPD, 31.5],
            [CourierType::POCZTA_POLSKA, 30.0],
            [CourierType::GLS, 40.0],
            [CourierType::ORLEN_PACZKA, 25.0],
            [CourierType::POCZTEX, 30.0],
            [CourierType::UPS, 70.0],
            [CourierType::FEDEX, 70.0],
            [CourierType::TNT, 68.0],
            [CourierType::MEEST, 68.0],
            [CourierType::AMBRO, 50.0],
            [CourierType::BLISKAPACZKA, 30.0],
        ];

        foreach ($weightLimitTestCases as [$courierType, $expectedLimit]) {
            $this->assertEquals(
                $expectedLimit,
                $courierType->getMaxWeight(),
                "Weight limit mismatch for {$courierType->value}"
            );
        }
    }

    /**
     * Test support for specific features
     */
    public function testFeatureSupport(): void
    {
        // Test pickup points support
        $pickupPointSupported = [
            CourierType::ORLEN_PACZKA,
            CourierType::POCZTA_POLSKA,
            CourierType::POCZTEX,
            CourierType::GLS,
            CourierType::BLISKAPACZKA,
        ];

        foreach ($pickupPointSupported as $courier) {
            $this->assertTrue(
                $courier->supportsPickupPoints(),
                "Courier {$courier->value} should support pickup points"
            );
        }

        // Test COD support
        $codSupported = [
            CourierType::DPD,
            CourierType::POCZTA_POLSKA,
            CourierType::GLS,
            CourierType::POCZTEX,
            CourierType::AMBRO,
            CourierType::BLISKAPACZKA,
        ];

        foreach ($codSupported as $courier) {
            $this->assertTrue(
                $courier->supportsCashOnDelivery(),
                "Courier {$courier->value} should support COD"
            );
        }

        // Test insurance support
        $insuranceSupported = [
            CourierType::DPD,
            CourierType::UPS,
            CourierType::FEDEX,
            CourierType::POCZTA_POLSKA,
            CourierType::GLS,
            CourierType::TNT,
            CourierType::POCZTEX,
            CourierType::AMBRO,
            CourierType::MEEST,
        ];

        foreach ($insuranceSupported as $courier) {
            $this->assertTrue(
                $courier->supportsInsurance(),
                "Courier {$courier->value} should support insurance"
            );
        }
    }

    /**
     * Test authentication methods
     */
    public function testAuthenticationMethods(): void
    {
        $authMethodTestCases = [
            [CourierType::UPS, \App\Courier\Enum\AuthenticationMethod::OAUTH2],
            [CourierType::FEDEX, \App\Courier\Enum\AuthenticationMethod::BASIC_AUTH],
            [CourierType::TNT, \App\Courier\Enum\AuthenticationMethod::BASIC_AUTH],
            [CourierType::MEEST, \App\Courier\Enum\AuthenticationMethod::OAUTH2],
            [CourierType::DPD, \App\Courier\Enum\AuthenticationMethod::SOAP_SESSION],
            [CourierType::POCZTA_POLSKA, \App\Courier\Enum\AuthenticationMethod::API_KEY],
            [CourierType::GLS, \App\Courier\Enum\AuthenticationMethod::API_KEY],
            [CourierType::ORLEN_PACZKA, \App\Courier\Enum\AuthenticationMethod::API_KEY],
            [CourierType::POCZTEX, \App\Courier\Enum\AuthenticationMethod::API_KEY],
            [CourierType::AMBRO, \App\Courier\Enum\AuthenticationMethod::API_KEY],
            [CourierType::BLISKAPACZKA, \App\Courier\Enum\AuthenticationMethod::API_KEY],
        ];

        foreach ($authMethodTestCases as [$courierType, $expectedMethod]) {
            $this->assertEquals(
                $expectedMethod,
                $courierType->getAuthenticationMethod(),
                "Authentication method mismatch for {$courierType->value}"
            );
        }
    }
}