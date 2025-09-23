<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Courier\Meest\Validation;

use App\Domain\Courier\Meest\Service\MeestBusinessValidator;
use App\Domain\Courier\Meest\Exception\MeestValidationException;
use App\Tests\Fixtures\MeestApiResponseFixtures;
use PHPUnit\Framework\TestCase;

/**
 * Unit Tests for MEEST Value Validation
 *
 * Tests cover specific validation requirements from correspondence:
 * - localTotalValue validation (required by MEEST API)
 * - items.value.value validation (required for each item)
 * - Currency validation and consistency
 * - Business rule validation
 * - Edge cases and boundary conditions
 */
class MeestValueValidationTest extends TestCase
{
    private MeestBusinessValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new MeestBusinessValidator();
    }

    /**
     * Test valid shipment with all required values passes validation
     */
    public function testValidShipmentWithAllRequiredValues(): void
    {
        $validData = MeestApiResponseFixtures::getCreateShipmentRequest();

        // Should not throw exception
        $this->validator->validateShipmentData($validData);
        $this->addToAssertionCount(1); // Verify no exception was thrown
    }

    /**
     * Test missing localTotalValue throws validation error
     * Requirement from correspondence: localTotalValue is required
     */
    public function testMissingLocalTotalValueThrowsValidationError(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        unset($invalidData['parcel']['value']['localTotalValue']);

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('localTotalValue is required');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test zero localTotalValue throws validation error
     */
    public function testZeroLocalTotalValueThrowsValidationError(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $invalidData['parcel']['value']['localTotalValue'] = 0.0;

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('localTotalValue must be greater than 0');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test negative localTotalValue throws validation error
     */
    public function testNegativeLocalTotalValueThrowsValidationError(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $invalidData['parcel']['value']['localTotalValue'] = -50.0;

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('localTotalValue must be greater than 0');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test missing localCurrency throws validation error
     */
    public function testMissingLocalCurrencyThrowsValidationError(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        unset($invalidData['parcel']['value']['localCurrency']);

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('localCurrency is required');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test invalid currency code throws validation error
     */
    public function testInvalidCurrencyCodeThrowsValidationError(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $invalidData['parcel']['value']['localCurrency'] = 'INVALID';

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('Invalid currency code: INVALID');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test missing items value throws validation error
     * Requirement from correspondence: items.value.value is required for each item
     */
    public function testMissingItemsValueThrowsValidationError(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        unset($invalidData['parcel']['items'][0]['value']['value']);

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('items[0].value.value is required');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test missing items value for second item throws validation error
     */
    public function testMissingSecondItemValueThrowsValidationError(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        unset($invalidData['parcel']['items'][1]['value']['value']);

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('items[1].value.value is required');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test zero item value throws validation error
     */
    public function testZeroItemValueThrowsValidationError(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $invalidData['parcel']['items'][0]['value']['value'] = 0.0;

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('items[0].value.value must be greater than 0');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test negative item value throws validation error
     */
    public function testNegativeItemValueThrowsValidationError(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $invalidData['parcel']['items'][0]['value']['value'] = -25.0;

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('items[0].value.value must be greater than 0');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test inconsistent item values sum vs localTotalValue
     */
    public function testInconsistentItemValuesSumVsLocalTotalValue(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $invalidData['parcel']['value']['localTotalValue'] = 50.0; // Total is 50
        // But items sum to 150 (75 + 75)

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('Sum of item values (150) does not match localTotalValue (50)');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test valid currency matching destination country
     */
    public function testValidCurrencyMatchingDestinationCountry(): void
    {
        $validData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $validData['recipient']['country'] = 'US';
        $validData['parcel']['value']['localCurrency'] = 'USD';

        // Should not throw exception
        $this->validator->validateShipmentData($validData);
        $this->addToAssertionCount(1);
    }

    /**
     * Test warning for currency not matching destination country
     */
    public function testCurrencyNotMatchingDestinationCountryGivesWarning(): void
    {
        $data = MeestApiResponseFixtures::getCreateShipmentRequest();
        $data['recipient']['country'] = 'GB'; // UK
        $data['parcel']['value']['localCurrency'] = 'USD'; // But using USD

        // Should generate warning but not fail validation
        $warnings = $this->validator->validateShipmentData($data);

        $this->assertNotEmpty($warnings);
        $this->assertStringContains('Currency USD may not be optimal for destination GB', implode(', ', $warnings));
    }

    /**
     * Test maximum value limit validation
     */
    public function testMaximumValueLimitValidation(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $invalidData['parcel']['value']['localTotalValue'] = 15000.0; // Over 10k limit

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('localTotalValue exceeds maximum allowed value of 10000');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test minimum value limit validation
     */
    public function testMinimumValueLimitValidation(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $invalidData['parcel']['value']['localTotalValue'] = 0.001; // Below minimum

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('localTotalValue must be at least 0.01');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test valid edge case values
     */
    public function testValidEdgeCaseValues(): void
    {
        $validData = MeestApiResponseFixtures::getCreateShipmentRequest();

        // Test minimum valid value
        $validData['parcel']['value']['localTotalValue'] = 0.01;
        $validData['parcel']['items'][0]['value']['value'] = 0.01;
        $validData['parcel']['items'][1]['value']['value'] = 0.0;

        $this->validator->validateShipmentData($validData);
        $this->addToAssertionCount(1);

        // Test maximum valid value
        $validData['parcel']['value']['localTotalValue'] = 10000.0;
        $validData['parcel']['items'][0]['value']['value'] = 5000.0;
        $validData['parcel']['items'][1]['value']['value'] = 5000.0;

        $this->validator->validateShipmentData($validData);
        $this->addToAssertionCount(1);
    }

    /**
     * Test validation with multiple items having different currencies (should fail)
     */
    public function testMultipleItemsWithDifferentCurrencies(): void
    {
        $invalidData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $invalidData['parcel']['items'][0]['value']['currency'] = 'EUR';
        $invalidData['parcel']['items'][1]['value']['currency'] = 'USD';

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('All items must use the same currency as localCurrency');

        $this->validator->validateShipmentData($invalidData);
    }

    /**
     * Test validation without items array (should pass)
     */
    public function testValidationWithoutItemsArray(): void
    {
        $validData = MeestApiResponseFixtures::getCreateShipmentRequest();
        unset($validData['parcel']['items']);

        // Should not throw exception - items are optional
        $this->validator->validateShipmentData($validData);
        $this->addToAssertionCount(1);
    }

    /**
     * Test validation with empty items array (should pass)
     */
    public function testValidationWithEmptyItemsArray(): void
    {
        $validData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $validData['parcel']['items'] = [];

        // Should not throw exception - empty items array is allowed
        $this->validator->validateShipmentData($validData);
        $this->addToAssertionCount(1);
    }

    /**
     * Test return shipment value validation
     */
    public function testReturnShipmentValueValidation(): void
    {
        $returnData = MeestApiResponseFixtures::getCreateReturnShipmentRequest();

        // Should not throw exception
        $this->validator->validateShipmentData($returnData);
        $this->addToAssertionCount(1);
    }

    /**
     * Test return shipment with missing value throws error
     */
    public function testReturnShipmentMissingValueThrowsError(): void
    {
        $invalidReturnData = MeestApiResponseFixtures::getCreateReturnShipmentRequest();
        unset($invalidReturnData['parcel']['value']['localTotalValue']);

        $this->expectException(MeestValidationException::class);
        $this->expectExceptionMessage('localTotalValue is required');

        $this->validator->validateShipmentData($invalidReturnData);
    }

    /**
     * Test high-value shipment business rules
     */
    public function testHighValueShipmentBusinessRules(): void
    {
        $highValueData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $highValueData['parcel']['value']['localTotalValue'] = 2000.0; // High value
        $highValueData['parcel']['items'][0]['value']['value'] = 1000.0;
        $highValueData['parcel']['items'][1]['value']['value'] = 1000.0;

        $warnings = $this->validator->validateShipmentData($highValueData);

        // Should generate warning about signature requirement for high-value shipments
        $this->assertContains('High-value shipments (>1000) require signature confirmation', $warnings);
    }

    /**
     * Test decimal precision validation
     */
    public function testDecimalPrecisionValidation(): void
    {
        $data = MeestApiResponseFixtures::getCreateShipmentRequest();

        // Test with excessive decimal precision
        $data['parcel']['value']['localTotalValue'] = 100.123456789;
        $data['parcel']['items'][0]['value']['value'] = 50.123456789;
        $data['parcel']['items'][1]['value']['value'] = 50.0;

        $warnings = $this->validator->validateShipmentData($data);

        // Should generate warning about decimal precision
        $this->assertContains('Value precision should not exceed 2 decimal places', $warnings);
    }

    /**
     * Test all supported currencies are valid
     */
    public function testAllSupportedCurrenciesAreValid(): void
    {
        $baseData = MeestApiResponseFixtures::getCreateShipmentRequest();
        $supportedCurrencies = ['USD', 'EUR', 'PLN', 'GBP', 'CAD', 'AUD', 'JPY', 'UAH'];

        foreach ($supportedCurrencies as $currency) {
            $data = $baseData;
            $data['parcel']['value']['localCurrency'] = $currency;

            // Remove items to avoid value consistency checks
            unset($data['parcel']['items']);

            // Should not throw exception for any supported currency
            $this->validator->validateShipmentData($data);
        }

        $this->addToAssertionCount(count($supportedCurrencies));
    }

    /**
     * Test business rules for different service types
     */
    public function testBusinessRulesForDifferentServiceTypes(): void
    {
        $baseData = MeestApiResponseFixtures::getCreateShipmentRequest();

        // Express service with high value
        $expressData = $baseData;
        $expressData['service_type'] = 'express';
        $expressData['parcel']['value']['localTotalValue'] = 3000.0;
        $expressData['parcel']['items'][0]['value']['value'] = 1500.0;
        $expressData['parcel']['items'][1]['value']['value'] = 1500.0;

        $warnings = $this->validator->validateShipmentData($expressData);

        $this->assertContains('Express service recommended for high-value shipments', $warnings);
    }

    /**
     * Test validation performance with large number of items
     */
    public function testValidationPerformanceWithManyItems(): void
    {
        $data = MeestApiResponseFixtures::getCreateShipmentRequest();

        // Create 100 items
        $items = [];
        for ($i = 0; $i < 100; $i++) {
            $items[] = [
                'description' => "Item {$i}",
                'quantity' => 1,
                'weight' => 0.1,
                'value' => ['value' => 1.0]
            ];
        }

        $data['parcel']['items'] = $items;
        $data['parcel']['value']['localTotalValue'] = 100.0;

        $startTime = microtime(true);
        $this->validator->validateShipmentData($data);
        $endTime = microtime(true);

        $executionTime = ($endTime - $startTime) * 1000; // Convert to milliseconds

        // Validation should complete within reasonable time even with many items
        $this->assertLessThan(1000, $executionTime, 'Validation should complete within 1 second for 100 items');
    }
}