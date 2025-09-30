<?php

declare(strict_types=1);

namespace App\Domain\Courier\DTO;

/**
 * Rating calculation response DTO with comprehensive pricing details
 * Migrated from CakePHP array structures to type-safe DTO
 */
readonly class RatingResponseDTO
{
    public function __construct(
        public string $serviceCode,
        public string $serviceName,
        public float $baseRate,
        public string $currency,
        public array $surcharges = [],
        public float $totalRate = 0,
        public ?int $transitDays = null,
        public ?\DateTimeInterface $estimatedDelivery = null,
        public bool $guaranteedDelivery = false,
        public ?string $deliveryCommitment = null,
        public array $includedServices = [],
        public array $availableOptions = [],
        public ?float $fuelSurcharge = null,
        public ?float $residentialSurcharge = null,
        public ?float $saturdayDeliverySurcharge = null,
        public ?float $signatureSurcharge = null,
        public ?float $insuranceFee = null,
        public ?float $codFee = null,
        public ?array $metadata = null,
        public ?\DateTimeInterface $ratedAt = null,
    ) {}

    /**
     * Create from courier API response
     */
    public static function fromApiResponse(array $response, string $currency = 'PLN'): self
    {
        $surcharges = [];
        $totalSurcharges = 0;

        // Parse surcharges from response
        if (isset($response['surcharges'])) {
            foreach ($response['surcharges'] as $surcharge) {
                $amount = (float) $surcharge['amount'];
                $surcharges[] = [
                    'type' => $surcharge['type'],
                    'description' => $surcharge['description'] ?? $surcharge['type'],
                    'amount' => $amount,
                ];
                $totalSurcharges += $amount;
            }
        }

        $baseRate = (float) ($response['base_rate'] ?? $response['rate'] ?? 0);
        $totalRate = $baseRate + $totalSurcharges;

        return new self(
            serviceCode: $response['service_code'],
            serviceName: $response['service_name'] ?? $response['service_code'],
            baseRate: $baseRate,
            currency: $response['currency'] ?? $currency,
            surcharges: $surcharges,
            totalRate: $totalRate,
            transitDays: isset($response['transit_days']) ? (int) $response['transit_days'] : null,
            estimatedDelivery: isset($response['estimated_delivery'])
                ? new \DateTimeImmutable($response['estimated_delivery'])
                : null,
            guaranteedDelivery: (bool) ($response['guaranteed_delivery'] ?? false),
            deliveryCommitment: $response['delivery_commitment'] ?? null,
            includedServices: $response['included_services'] ?? [],
            availableOptions: $response['available_options'] ?? [],
            fuelSurcharge: isset($response['fuel_surcharge']) ? (float) $response['fuel_surcharge'] : null,
            residentialSurcharge: isset($response['residential_surcharge']) ? (float) $response['residential_surcharge'] : null,
            saturdayDeliverySurcharge: isset($response['saturday_delivery_surcharge']) ? (float) $response['saturday_delivery_surcharge'] : null,
            signatureSurcharge: isset($response['signature_surcharge']) ? (float) $response['signature_surcharge'] : null,
            insuranceFee: isset($response['insurance_fee']) ? (float) $response['insurance_fee'] : null,
            codFee: isset($response['cod_fee']) ? (float) $response['cod_fee'] : null,
            metadata: $response['metadata'] ?? $response,
            ratedAt: new \DateTimeImmutable(),
        );
    }

    /**
     * Create rate with manual calculation
     */
    public static function create(
        string $serviceCode,
        string $serviceName,
        float $baseRate,
        string $currency = 'PLN'
    ): self {
        return new self(
            serviceCode: $serviceCode,
            serviceName: $serviceName,
            baseRate: $baseRate,
            currency: $currency,
            totalRate: $baseRate,
            ratedAt: new \DateTimeImmutable(),
        );
    }

    /**
     * Add surcharge to the rate
     */
    public function withSurcharge(string $type, string $description, float $amount): self
    {
        $surcharges = $this->surcharges;
        $surcharges[] = [
            'type' => $type,
            'description' => $description,
            'amount' => $amount,
        ];

        return new self(
            serviceCode: $this->serviceCode,
            serviceName: $this->serviceName,
            baseRate: $this->baseRate,
            currency: $this->currency,
            surcharges: $surcharges,
            totalRate: $this->totalRate + $amount,
            transitDays: $this->transitDays,
            estimatedDelivery: $this->estimatedDelivery,
            guaranteedDelivery: $this->guaranteedDelivery,
            deliveryCommitment: $this->deliveryCommitment,
            includedServices: $this->includedServices,
            availableOptions: $this->availableOptions,
            fuelSurcharge: $this->fuelSurcharge,
            residentialSurcharge: $this->residentialSurcharge,
            saturdayDeliverySurcharge: $this->saturdayDeliverySurcharge,
            signatureSurcharge: $this->signatureSurcharge,
            insuranceFee: $this->insuranceFee,
            codFee: $this->codFee,
            metadata: $this->metadata,
            ratedAt: $this->ratedAt,
        );
    }

    /**
     * Get total surcharge amount
     */
    public function getTotalSurcharges(): float
    {
        return array_sum(array_column($this->surcharges, 'amount'));
    }

    /**
     * Get formatted rate with currency
     */
    public function getFormattedRate(): string
    {
        return number_format($this->totalRate, 2) . ' ' . $this->currency;
    }

    /**
     * Get formatted base rate
     */
    public function getFormattedBaseRate(): string
    {
        return number_format($this->baseRate, 2) . ' ' . $this->currency;
    }

    /**
     * Get rate breakdown as array
     */
    public function getRateBreakdown(): array
    {
        return [
            'base_rate' => $this->baseRate,
            'surcharges' => $this->surcharges,
            'total_surcharges' => $this->getTotalSurcharges(),
            'total_rate' => $this->totalRate,
            'currency' => $this->currency,
        ];
    }

    /**
     * Check if service is express/expedited
     */
    public function isExpressService(): bool
    {
        $expressKeywords = ['express', 'expedited', 'next day', 'overnight', 'same day'];
        $serviceLower = strtolower($this->serviceName);

        return array_reduce($expressKeywords, function ($carry, $keyword) use ($serviceLower) {
            return $carry || str_contains($serviceLower, $keyword);
        }, false);
    }

    /**
     * Check if service includes tracking
     */
    public function includesTracking(): bool
    {
        return in_array('tracking', $this->includedServices) ||
               in_array('shipment_tracking', $this->includedServices);
    }

    /**
     * Check if service includes insurance
     */
    public function includesInsurance(): bool
    {
        return in_array('insurance', $this->includedServices) ||
               in_array('liability_coverage', $this->includedServices);
    }

    /**
     * Get delivery date range
     */
    public function getDeliveryDateRange(\DateTimeInterface $shipDate = null): array
    {
        $shipDate = $shipDate ?? new \DateTimeImmutable();

        if ($this->estimatedDelivery) {
            return [
                'earliest' => $this->estimatedDelivery,
                'latest' => $this->estimatedDelivery,
                'guaranteed' => $this->guaranteedDelivery,
            ];
        }

        if ($this->transitDays) {
            $earliest = $shipDate->modify("+{$this->transitDays} days");
            $latest = $earliest->modify('+1 day'); // Add buffer day

            return [
                'earliest' => $earliest,
                'latest' => $latest,
                'guaranteed' => $this->guaranteedDelivery,
            ];
        }

        // Default fallback
        return [
            'earliest' => $shipDate->modify('+1 day'),
            'latest' => $shipDate->modify('+7 days'),
            'guaranteed' => false,
        ];
    }

    /**
     * Convert to array for API responses
     */
    public function toArray(): array
    {
        return [
            'service_code' => $this->serviceCode,
            'service_name' => $this->serviceName,
            'base_rate' => $this->baseRate,
            'currency' => $this->currency,
            'surcharges' => $this->surcharges,
            'total_rate' => $this->totalRate,
            'formatted_rate' => $this->getFormattedRate(),
            'transit_days' => $this->transitDays,
            'estimated_delivery' => $this->estimatedDelivery?->format('c'),
            'guaranteed_delivery' => $this->guaranteedDelivery,
            'delivery_commitment' => $this->deliveryCommitment,
            'included_services' => $this->includedServices,
            'available_options' => $this->availableOptions,
            'rate_breakdown' => $this->getRateBreakdown(),
            'is_express' => $this->isExpressService(),
            'includes_tracking' => $this->includesTracking(),
            'includes_insurance' => $this->includesInsurance(),
            'rated_at' => $this->ratedAt?->format('c'),
            'metadata' => $this->metadata,
        ];
    }

    /**
     * Compare rates for sorting
     */
    public function compareTo(RatingResponseDTO $other): int
    {
        // Primary sort by total rate
        if ($this->totalRate !== $other->totalRate) {
            return $this->totalRate <=> $other->totalRate;
        }

        // Secondary sort by transit days (fewer days is better)
        if ($this->transitDays !== $other->transitDays) {
            return ($this->transitDays ?? 999) <=> ($other->transitDays ?? 999);
        }

        // Tertiary sort by guaranteed delivery (guaranteed is better)
        if ($this->guaranteedDelivery !== $other->guaranteedDelivery) {
            return $other->guaranteedDelivery <=> $this->guaranteedDelivery;
        }

        // Final sort by service name
        return strcmp($this->serviceName, $other->serviceName);
    }

    /**
     * Calculate cost per kilogram
     */
    public function getCostPerKg(float $weight): float
    {
        return $weight > 0 ? $this->totalRate / $weight : 0;
    }

    /**
     * Get service quality score (0-100)
     */
    public function getQualityScore(): int
    {
        $score = 50; // Base score

        // Add points for guaranteed delivery
        if ($this->guaranteedDelivery) {
            $score += 20;
        }

        // Add points for included services
        $score += count($this->includedServices) * 2;

        // Add points for express service
        if ($this->isExpressService()) {
            $score += 15;
        }

        // Subtract points for many surcharges
        $score -= count($this->surcharges) * 2;

        // Add points for fast delivery
        if ($this->transitDays && $this->transitDays <= 2) {
            $score += 10;
        }

        return max(0, min(100, $score));
    }
}