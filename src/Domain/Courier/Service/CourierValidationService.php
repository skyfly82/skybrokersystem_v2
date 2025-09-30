<?php

declare(strict_types=1);

namespace App\Domain\Courier\Service;

use App\Domain\Courier\DTO\ShipmentRequestDTO;
use App\Domain\Courier\DTO\RatingRequestDTO;
use App\Domain\Courier\DTO\LabelRequestDTO;
use App\Domain\Courier\Exception\CourierIntegrationException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Modern validation service using Symfony Validator component
 * Migrated from CakePHP validation patterns to comprehensive validation
 */
class CourierValidationService
{
    public function __construct(
        private ValidatorInterface $validator,
        private LoggerInterface $logger
    ) {}

    /**
     * Validate shipment request with comprehensive rules
     */
    public function validateShipmentRequest(ShipmentRequestDTO $request, string $courierName = ''): array
    {
        $this->logger->debug("Validating shipment request", [
            'courier' => $courierName,
            'tracking_number' => $request->referenceNumber ?? 'N/A',
        ]);

        $errors = [];

        // Basic DTO validation
        $dtoErrors = $request->validate();
        if (!empty($dtoErrors)) {
            $errors = array_merge($errors, $dtoErrors);
        }

        // Address validation
        $errors = array_merge($errors, $this->validateAddresses($request));

        // Parcel validation
        $errors = array_merge($errors, $this->validateParcel($request));

        // Service validation
        $errors = array_merge($errors, $this->validateService($request, $courierName));

        // Business rules validation
        $errors = array_merge($errors, $this->validateBusinessRules($request, $courierName));

        if (!empty($errors)) {
            $this->logger->warning("Shipment request validation failed", [
                'courier' => $courierName,
                'errors' => $errors,
            ]);
        }

        return $errors;
    }

    /**
     * Validate rating request
     */
    public function validateRatingRequest(RatingRequestDTO $request, string $courierName = ''): array
    {
        $this->logger->debug("Validating rating request", [
            'courier' => $courierName,
            'origin' => $request->originAddress->postalCode,
            'destination' => $request->destinationAddress->postalCode,
        ]);

        $errors = [];

        // Basic DTO validation
        $dtoErrors = $request->validate();
        if (!empty($dtoErrors)) {
            $errors = array_merge($errors, $dtoErrors);
        }

        // Distance validation
        if ($request->isInternational() && $this->requiresInternationalRestrictions($courierName)) {
            $errors = array_merge($errors, $this->validateInternationalShipping($request, $courierName));
        }

        // Service availability validation
        $errors = array_merge($errors, $this->validateServiceAvailability($request, $courierName));

        return $errors;
    }

    /**
     * Validate label request
     */
    public function validateLabelRequest(LabelRequestDTO $request, string $courierName = ''): array
    {
        $this->logger->debug("Validating label request", [
            'courier' => $courierName,
            'tracking_number' => $request->trackingNumber,
            'shipment_id' => $request->shipmentId,
        ]);

        $errors = [];

        // Basic DTO validation
        $dtoErrors = $request->validate();
        if (!empty($dtoErrors)) {
            $errors = array_merge($errors, $dtoErrors);
        }

        // Label-specific validation
        $errors = array_merge($errors, $this->validateLabelSpecific($request, $courierName));

        return $errors;
    }

    /**
     * Validate tracking number format for specific courier
     */
    public function validateTrackingNumber(string $trackingNumber, string $courierName): bool
    {
        $patterns = $this->getTrackingNumberPatterns();
        $pattern = $patterns[strtolower($courierName)] ?? null;

        if (!$pattern) {
            // Generic validation - at least 8 characters, alphanumeric
            return preg_match('/^[A-Za-z0-9]{8,}$/', $trackingNumber);
        }

        return preg_match($pattern, $trackingNumber);
    }

    /**
     * Validate postal code format for country
     */
    public function validatePostalCodeFormat(string $postalCode, string $countryCode): bool
    {
        $patterns = [
            'PL' => '/^\d{2}-\d{3}$/', // Polish: 00-000
            'DE' => '/^\d{5}$/', // German: 00000
            'GB' => '/^[A-Z]{1,2}\d[A-Z\d]? ?\d[A-Z]{2}$/i', // UK: SW1A 1AA
            'US' => '/^\d{5}(-\d{4})?$/', // US: 00000 or 00000-0000
            'FR' => '/^\d{5}$/', // French: 00000
            'IT' => '/^\d{5}$/', // Italian: 00000
            'ES' => '/^\d{5}$/', // Spanish: 00000
            'NL' => '/^\d{4} ?[A-Z]{2}$/i', // Dutch: 0000 AA
            'BE' => '/^\d{4}$/', // Belgian: 0000
            'CZ' => '/^\d{3} ?\d{2}$/', // Czech: 000 00
            'SK' => '/^\d{3} ?\d{2}$/', // Slovak: 000 00
        ];

        $pattern = $patterns[$countryCode] ?? '/^.+$/'; // Default: any non-empty
        return preg_match($pattern, $postalCode);
    }

    /**
     * Validate phone number format
     */
    public function validatePhoneNumber(string $phone, string $countryCode = 'PL'): bool
    {
        // Remove all non-digit characters except +
        $cleaned = preg_replace('/[^\d+]/', '', $phone);

        // Must be 9-15 digits (international standard)
        if (!preg_match('/^\+?\d{9,15}$/', $cleaned)) {
            return false;
        }

        // Country-specific validation
        return match($countryCode) {
            'PL' => preg_match('/^(\+48)?[0-9]{9}$/', $cleaned),
            'DE' => preg_match('/^(\+49)?[0-9]{10,11}$/', $cleaned),
            'GB' => preg_match('/^(\+44)?[0-9]{10,11}$/', $cleaned),
            'US' => preg_match('/^(\+1)?[0-9]{10}$/', $cleaned),
            default => true, // Generic validation passed
        };
    }

    /**
     * Validate addresses in shipment request
     */
    private function validateAddresses(ShipmentRequestDTO $request): array
    {
        $errors = [];

        // Validate postal codes
        if (!$this->validatePostalCodeFormat($request->senderAddress->postalCode, $request->senderAddress->country)) {
            $errors[] = "Invalid sender postal code format for {$request->senderAddress->country}";
        }

        if (!$this->validatePostalCodeFormat($request->recipientAddress->postalCode, $request->recipientAddress->country)) {
            $errors[] = "Invalid recipient postal code format for {$request->recipientAddress->country}";
        }

        // Validate phone numbers if provided
        if ($request->senderAddress->phone && !$this->validatePhoneNumber($request->senderAddress->phone, $request->senderAddress->country)) {
            $errors[] = "Invalid sender phone number format";
        }

        if ($request->recipientAddress->phone && !$this->validatePhoneNumber($request->recipientAddress->phone, $request->recipientAddress->country)) {
            $errors[] = "Invalid recipient phone number format";
        }

        // Check for same sender and recipient
        if ($this->areAddressesSimilar($request->senderAddress, $request->recipientAddress)) {
            $errors[] = "Sender and recipient addresses cannot be the same";
        }

        return $errors;
    }

    /**
     * Validate parcel details
     */
    private function validateParcel(ShipmentRequestDTO $request): array
    {
        $errors = [];
        $parcel = $request->parcelDetails;

        // Weight limits (common courier restrictions)
        if ($parcel->weight > 30) {
            $errors[] = "Parcel weight exceeds maximum limit of 30kg";
        }

        // Dimension limits
        $maxDimension = 120; // 120cm common max
        if ($parcel->length > $maxDimension || $parcel->width > $maxDimension || $parcel->height > $maxDimension) {
            $errors[] = "Parcel dimension exceeds maximum limit of {$maxDimension}cm";
        }

        // Length + girth limit
        $lengthPlusGirth = $parcel->getLengthPlusGirth();
        if ($lengthPlusGirth > 300) {
            $errors[] = "Parcel length + girth exceeds maximum limit of 300cm";
        }

        // Volume limits (example: 0.5m³)
        $maxVolume = 500000; // cm³
        if ($parcel->getVolume() > $maxVolume) {
            $errors[] = "Parcel volume exceeds maximum limit";
        }

        // Declared value validation
        if ($parcel->declaredValue && $parcel->declaredValue > 10000) {
            $errors[] = "Declared value exceeds maximum limit of 10,000";
        }

        return $errors;
    }

    /**
     * Validate service options
     */
    private function validateService(ShipmentRequestDTO $request, string $courierName): array
    {
        $errors = [];

        // Saturday delivery validation
        if ($request->saturdayDelivery) {
            $shipDate = $request->shipDate ?? new \DateTimeImmutable();
            $dayOfWeek = (int) $shipDate->format('w');

            if ($dayOfWeek === 0 || $dayOfWeek === 6) {
                $errors[] = "Saturday delivery cannot be scheduled for weekend shipments";
            }
        }

        // COD validation
        if ($request->cashOnDelivery) {
            if (!$request->codAmount || $request->codAmount <= 0) {
                $errors[] = "COD amount is required when cash on delivery is enabled";
            }

            if ($request->codAmount > 5000) {
                $errors[] = "COD amount exceeds maximum limit";
            }

            // Some couriers don't support international COD
            if ($request->senderAddress->country !== $request->recipientAddress->country) {
                $restrictedCouriers = ['inpost', 'dpd'];
                if (in_array(strtolower($courierName), $restrictedCouriers)) {
                    $errors[] = "{$courierName} doesn't support international COD";
                }
            }
        }

        return $errors;
    }

    /**
     * Validate business rules
     */
    private function validateBusinessRules(ShipmentRequestDTO $request, string $courierName): array
    {
        $errors = [];

        // Check restricted items (example rules)
        if ($request->parcelDetails->hazardous) {
            $allowedCouriers = ['dhl', 'ups', 'fedex'];
            if (!in_array(strtolower($courierName), $allowedCouriers)) {
                $errors[] = "{$courierName} doesn't accept hazardous materials";
            }
        }

        // Check fragile items handling
        if ($request->parcelDetails->fragile && $request->parcelDetails->weight > 10) {
            $errors[] = "Heavy fragile items require special handling";
        }

        // Pickup point validation for applicable couriers
        if ($request->pickupPointId && strtolower($courierName) === 'inpost') {
            if (!preg_match('/^[A-Z]{3}\d{3}[A-Z]?$/', $request->pickupPointId)) {
                $errors[] = "Invalid InPost pickup point format";
            }
        }

        return $errors;
    }

    /**
     * Validate international shipping restrictions
     */
    private function validateInternationalShipping(RatingRequestDTO $request, string $courierName): array
    {
        $errors = [];

        // Prohibited country pairs (example)
        $prohibitedRoutes = [
            'US' => ['CU', 'IR', 'KP'], // US sanctions
            'RU' => ['UA'], // Current restrictions
        ];

        $origin = $request->originAddress->country;
        $destination = $request->destinationAddress->country;

        if (isset($prohibitedRoutes[$origin]) && in_array($destination, $prohibitedRoutes[$origin])) {
            $errors[] = "Shipping from {$origin} to {$destination} is currently restricted";
        }

        // Value limits for international shipping
        $declaredValue = $request->parcelDetails->declaredValue ?? 0;
        if ($declaredValue > 1000) {
            $errors[] = "High-value international shipments require additional documentation";
        }

        return $errors;
    }

    /**
     * Validate service availability
     */
    private function validateServiceAvailability(RatingRequestDTO $request, string $courierName): array
    {
        $errors = [];

        // Service availability by route (simplified example)
        $serviceRestrictions = [
            'inpost' => [
                'countries' => ['PL', 'GB'], // InPost operates mainly in Poland and UK
            ],
            'ups' => [
                'min_weight' => 0.1, // UPS has minimum weight requirements
            ],
        ];

        if (isset($serviceRestrictions[strtolower($courierName)])) {
            $restrictions = $serviceRestrictions[strtolower($courierName)];

            // Country restrictions
            if (isset($restrictions['countries'])) {
                $allowedCountries = $restrictions['countries'];
                if (!in_array($request->originAddress->country, $allowedCountries) ||
                    !in_array($request->destinationAddress->country, $allowedCountries)) {
                    $errors[] = "{$courierName} doesn't service this route";
                }
            }

            // Weight restrictions
            if (isset($restrictions['min_weight']) && $request->parcelDetails->weight < $restrictions['min_weight']) {
                $errors[] = "Parcel weight is below minimum requirement for {$courierName}";
            }
        }

        return $errors;
    }

    /**
     * Validate label-specific requirements
     */
    private function validateLabelSpecific(LabelRequestDTO $request, string $courierName): array
    {
        $errors = [];

        // Validate tracking number format
        if (!$this->validateTrackingNumber($request->trackingNumber, $courierName)) {
            $errors[] = "Invalid tracking number format for {$courierName}";
        }

        // COD label validation
        if ($request->cashOnDelivery) {
            if (!$request->codAmount || $request->codAmount <= 0) {
                $errors[] = "COD amount is required for COD labels";
            }
        }

        return $errors;
    }

    /**
     * Check if addresses are suspiciously similar
     */
    private function areAddressesSimilar($address1, $address2): bool
    {
        return $address1->postalCode === $address2->postalCode &&
               $address1->city === $address2->city &&
               strtolower($address1->street) === strtolower($address2->street);
    }

    /**
     * Check if courier requires international shipping restrictions
     */
    private function requiresInternationalRestrictions(string $courierName): bool
    {
        $restrictiveCouriers = ['inpost', 'dpd', 'gls'];
        return in_array(strtolower($courierName), $restrictiveCouriers);
    }

    /**
     * Get tracking number validation patterns for different couriers
     */
    private function getTrackingNumberPatterns(): array
    {
        return [
            'inpost' => '/^[0-9]{24}$/', // InPost: 24 digits
            'dhl' => '/^[0-9]{10}$/', // DHL: 10 digits
            'ups' => '/^1Z[0-9A-Z]{16}$/', // UPS: 1Z + 16 alphanumeric
            'fedex' => '/^[0-9]{12,14}$/', // FedEx: 12-14 digits
            'dpd' => '/^[0-9]{14}$/', // DPD: 14 digits
            'gls' => '/^[0-9]{11}$/', // GLS: 11 digits
        ];
    }
}