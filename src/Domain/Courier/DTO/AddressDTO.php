<?php

declare(strict_types=1);

namespace App\Domain\Courier\DTO;

/**
 * Address data transfer object with comprehensive validation
 * Migrated from CakePHP array structures to type-safe DTO
 */
readonly class AddressDTO
{
    public function __construct(
        public string $name,
        public string $company,
        public string $street,
        public string $city,
        public string $postalCode,
        public string $country,
        public ?string $state = null,
        public ?string $phone = null,
        public ?string $email = null,
        public ?string $buildingNumber = null,
        public ?string $apartmentNumber = null,
        public ?string $district = null,
        public ?string $additionalInfo = null,
    ) {}

    /**
     * Create from array (for legacy compatibility)
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? '',
            company: $data['company'] ?? '',
            street: $data['street'] ?? '',
            city: $data['city'] ?? '',
            postalCode: $data['postal_code'] ?? $data['zip'] ?? '',
            country: $data['country'] ?? 'PL',
            state: $data['state'] ?? $data['province'] ?? null,
            phone: $data['phone'] ?? null,
            email: $data['email'] ?? null,
            buildingNumber: $data['building_number'] ?? $data['house_number'] ?? null,
            apartmentNumber: $data['apartment_number'] ?? $data['flat_number'] ?? null,
            district: $data['district'] ?? null,
            additionalInfo: $data['additional_info'] ?? $data['note'] ?? null,
        );
    }

    /**
     * Convert to array for API requests
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'company' => $this->company,
            'street' => $this->street,
            'city' => $this->city,
            'postal_code' => $this->postalCode,
            'country' => $this->country,
            'state' => $this->state,
            'phone' => $this->phone,
            'email' => $this->email,
            'building_number' => $this->buildingNumber,
            'apartment_number' => $this->apartmentNumber,
            'district' => $this->district,
            'additional_info' => $this->additionalInfo,
        ], fn($value) => $value !== null && $value !== '');
    }

    /**
     * Get full street address
     */
    public function getFullStreet(): string
    {
        $parts = array_filter([
            $this->street,
            $this->buildingNumber,
            $this->apartmentNumber ? "/{$this->apartmentNumber}" : null,
        ]);

        return implode(' ', $parts);
    }

    /**
     * Get formatted address for display
     */
    public function getFormattedAddress(): string
    {
        $lines = [];

        // Name and company
        if (!empty($this->name)) {
            $lines[] = $this->name;
        }
        if (!empty($this->company)) {
            $lines[] = $this->company;
        }

        // Street address
        $lines[] = $this->getFullStreet();

        // City and postal code
        $cityLine = $this->postalCode . ' ' . $this->city;
        if (!empty($this->state)) {
            $cityLine .= ', ' . $this->state;
        }
        $lines[] = $cityLine;

        // Country (if not Poland)
        if ($this->country !== 'PL') {
            $lines[] = $this->getCountryName();
        }

        return implode("\n", array_filter($lines));
    }

    /**
     * Validate address fields
     */
    public function validate(): array
    {
        $errors = [];

        if (empty($this->name) && empty($this->company)) {
            $errors[] = 'Name or company is required';
        }

        if (empty($this->street)) {
            $errors[] = 'Street address is required';
        }

        if (empty($this->city)) {
            $errors[] = 'City is required';
        }

        if (empty($this->postalCode)) {
            $errors[] = 'Postal code is required';
        } elseif (!$this->validatePostalCode()) {
            $errors[] = 'Invalid postal code format';
        }

        if (empty($this->country)) {
            $errors[] = 'Country is required';
        } elseif (strlen($this->country) !== 2) {
            $errors[] = 'Country must be a 2-letter ISO code';
        }

        // Validate phone format if provided
        if ($this->phone && !$this->validatePhone()) {
            $errors[] = 'Invalid phone number format';
        }

        // Validate email format if provided
        if ($this->email && !filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address format';
        }

        return $errors;
    }

    /**
     * Validate postal code format based on country
     */
    private function validatePostalCode(): bool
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

        $pattern = $patterns[$this->country] ?? '/^.+$/'; // Default: any non-empty
        return (bool) preg_match($pattern, $this->postalCode);
    }

    /**
     * Validate phone number format
     */
    private function validatePhone(): bool
    {
        // Remove all non-digit characters except +
        $cleaned = preg_replace('/[^\d+]/', '', $this->phone);

        // Must be 9-15 digits (international standard)
        return preg_match('/^\+?\d{9,15}$/', $cleaned);
    }

    /**
     * Get country name from ISO code
     */
    public function getCountryName(): string
    {
        $countries = [
            'PL' => 'Poland',
            'DE' => 'Germany',
            'GB' => 'United Kingdom',
            'US' => 'United States',
            'FR' => 'France',
            'IT' => 'Italy',
            'ES' => 'Spain',
            'NL' => 'Netherlands',
            'BE' => 'Belgium',
            'CZ' => 'Czech Republic',
            'SK' => 'Slovakia',
            'AT' => 'Austria',
            'CH' => 'Switzerland',
            'DK' => 'Denmark',
            'SE' => 'Sweden',
            'NO' => 'Norway',
            'FI' => 'Finland',
        ];

        return $countries[$this->country] ?? $this->country;
    }

    /**
     * Check if address is international (outside Poland)
     */
    public function isInternational(): bool
    {
        return $this->country !== 'PL';
    }

    /**
     * Check if address is European Union
     */
    public function isEU(): bool
    {
        $euCountries = [
            'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI',
            'FR', 'GR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT',
            'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK'
        ];

        return in_array($this->country, $euCountries);
    }
}