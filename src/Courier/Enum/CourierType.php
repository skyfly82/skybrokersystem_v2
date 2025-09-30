<?php

declare(strict_types=1);

namespace App\Courier\Enum;

/**
 * Supported courier service types
 */
enum CourierType: string
{
    // Primary Polish couriers
    case INPOST = 'inpost';
    case DPD = 'dpd';
    case POCZTA_POLSKA = 'poczta_polska';
    case GLS = 'gls';
    case ORLEN_PACZKA = 'orlen_paczka';
    case POCZTEX = 'pocztex';

    // International couriers
    case DHL = 'dhl';
    case UPS = 'ups';
    case FEDEX = 'fedex';
    case TNT = 'tnt';

    // Regional Polish couriers
    case AMBRO = 'ambro';
    case BLISKAPACZKA = 'bliskapaczka';
    case MEEST = 'meest';
    case RABEN = 'raben';
    case SCHENKER = 'schenker';
    case DSV = 'dsv';

    // Express couriers
    case PWR = 'pwr';
    case K_EX = 'k_ex';
    case SAME_DAY = 'same_day';
    case SPRINT = 'sprint';

    // Additional couriers
    case HERMES = 'hermes';
    case MONDIAL_RELAY = 'mondial_relay';
    case COLISSIMO = 'colissimo';

    /**
     * Get human-readable display name
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            // Primary Polish couriers
            self::INPOST => 'InPost',
            self::DPD => 'DPD Poland',
            self::POCZTA_POLSKA => 'Poczta Polska',
            self::GLS => 'GLS Poland',
            self::ORLEN_PACZKA => 'Orlen Paczka',
            self::POCZTEX => 'Pocztex',

            // International couriers
            self::DHL => 'DHL Express',
            self::UPS => 'UPS',
            self::FEDEX => 'FedEx',
            self::TNT => 'TNT Express',

            // Regional Polish couriers
            self::AMBRO => 'Ambro Express',
            self::BLISKAPACZKA => 'Bliska Paczka',
            self::MEEST => 'Meest Express',
            self::RABEN => 'Raben Logistics',
            self::SCHENKER => 'DB Schenker',
            self::DSV => 'DSV',

            // Express couriers
            self::PWR => 'PWR Kurier',
            self::K_EX => 'K-EX Express',
            self::SAME_DAY => 'SameDay Courier',
            self::SPRINT => 'Sprint Courier',

            // Additional couriers
            self::HERMES => 'Hermes',
            self::MONDIAL_RELAY => 'Mondial Relay',
            self::COLISSIMO => 'Colissimo',
        };
    }

    /**
     * Get courier service class name
     */
    public function getServiceClass(): string
    {
        return match ($this) {
            // Primary Polish couriers
            self::INPOST => 'App\Courier\InPost\Service\InPostServiceAdapter',
            self::DPD => 'App\Courier\DPD\Service\DpdService',
            self::POCZTA_POLSKA => 'App\Courier\PocztowaPolska\Service\PocztowaPolskaService',
            self::GLS => 'App\Courier\GLS\Service\GlsService',
            self::ORLEN_PACZKA => 'App\Courier\OrlenPaczka\Service\OrlenPaczkaService',
            self::POCZTEX => 'App\Courier\Pocztex\Service\PocztexService',

            // International couriers
            self::DHL => 'App\Courier\DHL\Service\DHLService',
            self::UPS => 'App\Courier\UPS\Service\UpsService',
            self::FEDEX => 'App\Courier\FedEx\Service\FedExService',
            self::TNT => 'App\Courier\TNT\Service\TntService',

            // Regional Polish couriers
            self::AMBRO => 'App\Courier\Ambro\Service\AmbroService',
            self::BLISKAPACZKA => 'App\Courier\BliskaPaczka\Service\BliskaPaczkaService',
            self::MEEST => 'App\Courier\Meest\Service\MeestService',
            self::RABEN => 'App\Courier\Raben\Service\RabenService',
            self::SCHENKER => 'App\Courier\Schenker\Service\SchenkerService',
            self::DSV => 'App\Courier\DSV\Service\DsvService',

            // Express couriers
            self::PWR => 'App\Courier\PWR\Service\PwrService',
            self::K_EX => 'App\Courier\KEX\Service\KexService',
            self::SAME_DAY => 'App\Courier\SameDay\Service\SameDayService',
            self::SPRINT => 'App\Courier\Sprint\Service\SprintService',

            // Additional couriers
            self::HERMES => 'App\Courier\Hermes\Service\HermesService',
            self::MONDIAL_RELAY => 'App\Courier\MondialRelay\Service\MondialRelayService',
            self::COLISSIMO => 'App\Courier\Colissimo\Service\ColissimoService',
        };
    }

    /**
     * Check if courier supports pickup points/lockers
     */
    public function supportsPickupPoints(): bool
    {
        return match ($this) {
            self::INPOST, self::ORLEN_PACZKA, self::DHL, self::POCZTA_POLSKA,
            self::POCZTEX, self::GLS, self::BLISKAPACZKA, self::HERMES,
            self::MONDIAL_RELAY => true,
            default => false,
        };
    }

    /**
     * Check if courier supports cash on delivery
     */
    public function supportsCashOnDelivery(): bool
    {
        return match ($this) {
            self::INPOST, self::DPD, self::POCZTA_POLSKA, self::GLS,
            self::POCZTEX, self::AMBRO, self::BLISKAPACZKA, self::PWR,
            self::K_EX, self::SPRINT => true,
            default => false,
        };
    }

    /**
     * Check if courier supports insurance
     */
    public function supportsInsurance(): bool
    {
        return match ($this) {
            self::INPOST, self::DPD, self::UPS, self::DHL, self::FEDEX,
            self::POCZTA_POLSKA, self::GLS, self::TNT, self::POCZTEX,
            self::AMBRO, self::MEEST, self::RABEN, self::SCHENKER, self::DSV => true,
            default => false,
        };
    }

    /**
     * Get supported countries (ISO 2 letter codes)
     */
    public function getSupportedCountries(): array
    {
        return match ($this) {
            // Polish domestic only
            self::POCZTA_POLSKA, self::ORLEN_PACZKA, self::POCZTEX,
            self::BLISKAPACZKA, self::PWR, self::K_EX, self::SAME_DAY,
            self::SPRINT => ['PL'],

            // European couriers
            self::INPOST => ['PL', 'IT', 'FR', 'ES', 'GB', 'UK'],
            self::DPD => ['PL', 'DE', 'FR', 'IT', 'ES', 'GB', 'NL', 'BE', 'AT', 'CZ', 'SK', 'HU'],
            self::GLS => ['PL', 'DE', 'FR', 'IT', 'ES', 'AT', 'CZ', 'SK', 'SI', 'HR', 'HU'],
            self::HERMES => ['DE', 'AT', 'CH', 'NL', 'BE', 'FR', 'IT', 'ES', 'PL'],
            self::MONDIAL_RELAY => ['FR', 'BE', 'NL', 'LU', 'ES', 'PT', 'PL'],
            self::COLISSIMO => ['FR', 'BE', 'CH', 'LU', 'MC', 'AD'],

            // International express
            self::MEEST => ['PL', 'UA', 'BY', 'RU', 'KZ', 'MD', 'LT', 'LV', 'EE'],
            self::AMBRO => ['PL', 'DE', 'CZ', 'SK', 'AT', 'HU'],

            // Worldwide
            self::UPS, self::DHL, self::FEDEX, self::TNT => ['*'],

            // Logistics companies
            self::RABEN => ['PL', 'DE', 'CZ', 'SK', 'AT', 'HU', 'BY', 'UA', 'LT', 'LV', 'EE'],
            self::SCHENKER => ['*'], // DB Schenker worldwide
            self::DSV => ['*'], // DSV worldwide
        };
    }

    /**
     * Get maximum package weight in kg
     */
    public function getMaxWeight(): float
    {
        return match ($this) {
            // Pickup point couriers (limited weight)
            self::INPOST, self::ORLEN_PACZKA => 25.0,
            self::BLISKAPACZKA => 30.0,

            // Standard domestic couriers
            self::POCZTA_POLSKA, self::POCZTEX => 30.0,
            self::DPD => 31.5,
            self::GLS => 40.0,

            // Express domestic
            self::AMBRO, self::PWR, self::K_EX, self::SAME_DAY, self::SPRINT => 50.0,

            // European couriers
            self::HERMES => 31.5,
            self::MONDIAL_RELAY => 30.0,
            self::COLISSIMO => 30.0,
            self::MEEST => 68.0,

            // International express
            self::UPS, self::DHL, self::FEDEX => 70.0,
            self::TNT => 68.0,

            // Logistics (freight)
            self::RABEN, self::SCHENKER, self::DSV => 1000.0,
        };
    }

    /**
     * Get courier category
     */
    public function getCategory(): CourierCategory
    {
        return match ($this) {
            self::INPOST, self::DPD, self::POCZTA_POLSKA, self::GLS,
            self::ORLEN_PACZKA, self::POCZTEX, self::BLISKAPACZKA => CourierCategory::DOMESTIC,

            self::AMBRO, self::PWR, self::K_EX, self::SAME_DAY,
            self::SPRINT => CourierCategory::EXPRESS,

            self::DHL, self::UPS, self::FEDEX, self::TNT => CourierCategory::INTERNATIONAL,

            self::MEEST, self::HERMES, self::MONDIAL_RELAY,
            self::COLISSIMO => CourierCategory::REGIONAL,

            self::RABEN, self::SCHENKER, self::DSV => CourierCategory::FREIGHT,
        };
    }

    /**
     * Get authentication method
     */
    public function getAuthenticationMethod(): AuthenticationMethod
    {
        return match ($this) {
            self::INPOST, self::UPS, self::MEEST => AuthenticationMethod::OAUTH2,
            self::DHL, self::FEDEX, self::TNT => AuthenticationMethod::BASIC_AUTH,
            self::DPD => AuthenticationMethod::SOAP_SESSION,
            default => AuthenticationMethod::API_KEY,
        };
    }

    /**
     * Get supported label formats
     */
    public function getSupportedLabelFormats(): array
    {
        return match ($this) {
            self::INPOST, self::DPD, self::GLS, self::AMBRO,
            self::BLISKAPACZKA => ['PDF', 'ZPL'],

            self::UPS, self::DHL, self::FEDEX, self::TNT => ['PDF', 'ZPL', 'EPL'],

            self::POCZTA_POLSKA, self::POCZTEX, self::ORLEN_PACZKA => ['PDF'],

            self::RABEN, self::SCHENKER, self::DSV => ['PDF', 'ZPL', 'EPL', 'ZEBRA'],

            default => ['PDF'],
        };
    }

    /**
     * Check if courier supports international shipping
     */
    public function supportsInternationalShipping(): bool
    {
        return !in_array('PL', $this->getSupportedCountries(), true) ||
               count($this->getSupportedCountries()) > 1 ||
               in_array('*', $this->getSupportedCountries(), true);
    }

    /**
     * Check if courier supports same-day delivery
     */
    public function supportsSameDayDelivery(): bool
    {
        return match ($this) {
            self::SAME_DAY, self::PWR, self::K_EX, self::SPRINT,
            self::AMBRO => true,
            default => false,
        };
    }

    /**
     * Check if courier supports Saturday delivery
     */
    public function supportsSaturdayDelivery(): bool
    {
        return match ($this) {
            self::INPOST, self::DPD, self::UPS, self::DHL, self::FEDEX,
            self::GLS, self::PWR, self::AMBRO => true,
            default => false,
        };
    }

    /**
     * Get API base URL (sandbox/production based on environment)
     */
    public function getApiBaseUrl(bool $sandbox = false): string
    {
        if ($sandbox) {
            return $this->getSandboxApiUrl();
        }

        return match ($this) {
            self::INPOST => 'https://api-shipx-pl.easypack24.net',
            self::DPD => 'https://api.dpd.pl',
            self::DHL => 'https://api-eu.dhl.com',
            self::UPS => 'https://onlinetools.ups.com',
            self::FEDEX => 'https://apis.fedex.com',
            self::TNT => 'https://api.tnt.com',
            self::MEEST => 'https://api.meest.com',
            default => '',
        };
    }

    /**
     * Get sandbox API URL
     */
    private function getSandboxApiUrl(): string
    {
        return match ($this) {
            self::INPOST => 'https://sandbox-api-shipx-pl.easypack24.net',
            self::DPD => 'https://sandbox.dpd.pl',
            self::DHL => 'https://api-mock.dhl.com',
            self::UPS => 'https://wwwcie.ups.com',
            self::FEDEX => 'https://apis-sandbox.fedex.com',
            self::TNT => 'https://api-test.tnt.com',
            self::MEEST => 'https://sandbox-api.meest.com',
            default => '',
        };
    }

    /**
     * Get all courier types by category
     */
    public static function getByCategory(CourierCategory $category): array
    {
        return array_filter(
            self::cases(),
            fn(self $courier) => $courier->getCategory() === $category
        );
    }

    /**
     * Get couriers supporting specific feature
     */
    public static function getWithFeature(string $feature): array
    {
        return array_filter(
            self::cases(),
            fn(self $courier) => match ($feature) {
                'pickup_points' => $courier->supportsPickupPoints(),
                'cod' => $courier->supportsCashOnDelivery(),
                'insurance' => $courier->supportsInsurance(),
                'international' => $courier->supportsInternationalShipping(),
                'same_day' => $courier->supportsSameDayDelivery(),
                'saturday' => $courier->supportsSaturdayDelivery(),
                default => false,
            }
        );
    }
}