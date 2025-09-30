<?php

declare(strict_types=1);

namespace App\Courier\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Address data transfer object
 */
readonly class AddressDto
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $name,

        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $street,

        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public string $city,

        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 20)]
        public string $postalCode,

        #[Assert\NotBlank]
        #[Assert\Country]
        public string $country,

        #[Assert\Length(max: 100)]
        public ?string $state = null,

        #[Assert\Length(max: 255)]
        public ?string $company = null,

        #[Assert\Email]
        public ?string $email = null,

        #[Assert\Length(max: 20)]
        public ?string $phone = null,

        #[Assert\Length(max: 500)]
        public ?string $instructions = null,

        public array $metadata = []
    ) {
    }

    /**
     * Create from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? '',
            street: $data['street'] ?? '',
            city: $data['city'] ?? '',
            postalCode: $data['postal_code'] ?? '',
            country: $data['country'] ?? 'PL',
            state: $data['state'] ?? null,
            company: $data['company'] ?? null,
            email: $data['email'] ?? null,
            phone: $data['phone'] ?? null,
            instructions: $data['instructions'] ?? null,
            metadata: $data['metadata'] ?? []
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'street' => $this->street,
            'city' => $this->city,
            'postal_code' => $this->postalCode,
            'country' => $this->country,
            'state' => $this->state,
            'company' => $this->company,
            'email' => $this->email,
            'phone' => $this->phone,
            'instructions' => $this->instructions,
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Get full address as single string
     */
    public function getFullAddress(): string
    {
        $parts = array_filter([
            $this->street,
            $this->city,
            $this->postalCode,
            $this->state,
            $this->country,
        ]);

        return implode(', ', $parts);
    }

    /**
     * Check if address is complete
     */
    public function isComplete(): bool
    {
        return !empty($this->name) &&
               !empty($this->street) &&
               !empty($this->city) &&
               !empty($this->postalCode) &&
               !empty($this->country);
    }

    /**
     * Check if address is residential
     */
    public function isResidential(): bool
    {
        return empty($this->company);
    }

    /**
     * Validate Polish postal code format
     */
    public function hasValidPolishPostalCode(): bool
    {
        if ($this->country !== 'PL') {
            return true; // Not applicable for non-Polish addresses
        }

        return (bool) preg_match('/^\d{2}-\d{3}$/', $this->postalCode);
    }

    /**
     * Get formatted display name with company if available
     */
    public function getDisplayName(): string
    {
        if ($this->company) {
            return sprintf('%s (%s)', $this->name, $this->company);
        }

        return $this->name;
    }

    /**
     * Create copy with updated fields
     */
    public function with(array $updates): self
    {
        return new self(
            name: $updates['name'] ?? $this->name,
            street: $updates['street'] ?? $this->street,
            city: $updates['city'] ?? $this->city,
            postalCode: $updates['postal_code'] ?? $this->postalCode,
            country: $updates['country'] ?? $this->country,
            state: $updates['state'] ?? $this->state,
            company: $updates['company'] ?? $this->company,
            email: $updates['email'] ?? $this->email,
            phone: $updates['phone'] ?? $this->phone,
            instructions: $updates['instructions'] ?? $this->instructions,
            metadata: $updates['metadata'] ?? $this->metadata
        );
    }
}