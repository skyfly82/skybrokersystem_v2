<?php

declare(strict_types=1);

namespace App\Courier\Enum;

/**
 * Courier service categories for business classification
 */
enum CourierCategory: string
{
    case DOMESTIC = 'domestic';
    case EXPRESS = 'express';
    case INTERNATIONAL = 'international';
    case REGIONAL = 'regional';
    case FREIGHT = 'freight';

    /**
     * Get display name for the category
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::DOMESTIC => 'Domestic Services',
            self::EXPRESS => 'Express Delivery',
            self::INTERNATIONAL => 'International Express',
            self::REGIONAL => 'Regional Networks',
            self::FREIGHT => 'Freight & Logistics',
        };
    }

    /**
     * Get description of the category
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::DOMESTIC => 'Local and national delivery services within the country',
            self::EXPRESS => 'Same-day and express delivery services',
            self::INTERNATIONAL => 'Cross-border express shipping worldwide',
            self::REGIONAL => 'Regional networks covering specific geographical areas',
            self::FREIGHT => 'Heavy freight and logistics services',
        };
    }

    /**
     * Get typical delivery time range for category
     */
    public function getTypicalDeliveryTime(): string
    {
        return match ($this) {
            self::DOMESTIC => '1-3 business days',
            self::EXPRESS => 'Same day - Next day',
            self::INTERNATIONAL => '1-7 business days',
            self::REGIONAL => '2-5 business days',
            self::FREIGHT => '3-10 business days',
        };
    }

    /**
     * Get priority level (1 = highest, 5 = lowest)
     */
    public function getPriority(): int
    {
        return match ($this) {
            self::EXPRESS => 1,
            self::DOMESTIC => 2,
            self::INTERNATIONAL => 3,
            self::REGIONAL => 4,
            self::FREIGHT => 5,
        };
    }
}