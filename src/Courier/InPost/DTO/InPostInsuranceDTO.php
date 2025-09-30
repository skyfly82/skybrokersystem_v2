<?php

declare(strict_types=1);

namespace App\Courier\InPost\DTO;

/**
 * InPost insurance DTO
 */
readonly class InPostInsuranceDTO
{
    public function __construct(
        public float $amount,
        public string $currency = 'PLN'
    ) {
    }

    public function toApiArray(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency
        ];
    }
}