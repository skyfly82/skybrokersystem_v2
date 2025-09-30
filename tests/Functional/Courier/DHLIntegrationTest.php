<?php

declare(strict_types=1);

namespace App\Tests\Functional\Courier;

use App\Courier\DHL\Service\DHLService;
use App\Courier\DHL\Exception\DHLIntegrationException;
use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Service\CourierSecretsService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Functional tests for DHL integration
 * Tests the complete DHL integration stack without actual API calls
 */
class DHLIntegrationTest extends KernelTestCase
{
    private DHLService $dhlService;
    private CourierSecretsService $secretsService;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        $this->dhlService = $container->get(DHLService::class);
        $this->secretsService = $container->get(CourierSecretsService::class);
    }

    public function testDHLServiceCanBeInstantiated(): void
    {
        $this->assertInstanceOf(DHLService::class, $this->dhlService);
    }

    public function testDHLServiceImplementsRequiredInterface(): void
    {
        $this->assertInstanceOf(
            \App\Domain\Courier\Contracts\CourierIntegrationInterface::class,
            $this->dhlService
        );
    }

    public function testValidateTrackingNumber(): void
    {
        // Valid DHL tracking numbers
        $this->assertTrue($this->dhlService->validateTrackingNumber('1234567890'));
        $this->assertTrue($this->dhlService->validateTrackingNumber('12345678901'));

        // Invalid tracking numbers
        $this->assertFalse($this->dhlService->validateTrackingNumber('123')); // too short
        $this->assertFalse($this->dhlService->validateTrackingNumber('123456789012')); // too long
        $this->assertFalse($this->dhlService->validateTrackingNumber('12345678ab')); // contains letters
    }

    public function testGenerateTrackingNumber(): void
    {
        // DHL generates tracking numbers via API, so this should return empty string
        $result = $this->dhlService->generateTrackingNumber();
        $this->assertEquals('', $result);
    }

    public function testLabelServiceMethods(): void
    {
        // Test available label types
        $availableTypes = $this->dhlService->getAvailableLabelTypes();
        $this->assertIsArray($availableTypes);
        $this->assertContains('ZPL', $availableTypes);
        $this->assertContains('LBL', $availableTypes);
        $this->assertContains('LP', $availableTypes);
    }

    public function testDHLIntegrationExceptionStaticMethods(): void
    {
        $authException = DHLIntegrationException::authenticationFailed();
        $this->assertInstanceOf(DHLIntegrationException::class, $authException);
        $this->assertEquals(401, $authException->getCode());
        $this->assertStringContainsString('authentication failed', $authException->getMessage());

        $trackingException = DHLIntegrationException::trackingNotFound('1234567890');
        $this->assertInstanceOf(DHLIntegrationException::class, $trackingException);
        $this->assertEquals(404, $trackingException->getCode());
        $this->assertStringContainsString('1234567890', $trackingException->getMessage());

        $weightException = DHLIntegrationException::invalidWeight(100.0);
        $this->assertInstanceOf(DHLIntegrationException::class, $weightException);
        $this->assertEquals(400, $weightException->getCode());
        $this->assertStringContainsString('100', $weightException->getMessage());

        $rateLimitException = DHLIntegrationException::apiRateLimit(30);
        $this->assertInstanceOf(DHLIntegrationException::class, $rateLimitException);
        $this->assertEquals(429, $rateLimitException->getCode());
        $this->assertStringContainsString('30 seconds', $rateLimitException->getMessage());
    }

    public function testSecretsServiceHasDHLMethods(): void
    {
        // Test that CourierSecretsService has DHL-specific methods
        $this->assertTrue(method_exists($this->secretsService, 'getDhlCredentials'));
        $this->assertTrue(method_exists($this->secretsService, 'getDhlApiKey'));
        $this->assertTrue(method_exists($this->secretsService, 'getDhlTrackingApiKey'));
        $this->assertTrue(method_exists($this->secretsService, 'getDhlAccountNumber'));
        $this->assertTrue(method_exists($this->secretsService, 'setDhlApiKeys'));
    }

    public function testCreateShipmentValidation(): void
    {
        $invalidRequest = ShipmentRequestDTO::fromArray([
            'senderName' => '',
            'senderEmail' => 'invalid-email',
            'senderAddress' => '',
            'senderPostalCode' => '',
            'senderCity' => '',
            'senderCountryCode' => '',
            'recipientName' => '',
            'recipientEmail' => 'invalid-email',
            'recipientAddress' => '',
            'recipientPostalCode' => '',
            'recipientCity' => '',
            'recipientCountryCode' => '',
            'weight' => -1,
        ]);

        $this->expectException(DHLIntegrationException::class);
        $this->expectExceptionMessage('Address fields cannot be empty');

        // This will fail validation before making any API call
        $this->dhlService->createShipment($invalidRequest);
    }

    public function testProcessWebhookWithInvalidPayload(): void
    {
        $invalidPayload = [
            'invalid' => 'data'
        ];

        $result = $this->dhlService->processWebhook($invalidPayload);
        $this->assertFalse($result);
    }

    public function testProcessWebhookWithValidPayload(): void
    {
        $validPayload = [
            'trackingNumber' => '1234567890',
            'status' => 'delivered'
        ];

        $result = $this->dhlService->processWebhook($validPayload);
        $this->assertTrue($result);
    }
}