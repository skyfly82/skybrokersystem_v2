<?php

declare(strict_types=1);

namespace App\Courier\Enum;

/**
 * Delivery service types supported by courier systems
 */
enum ServiceType: string
{
    case STANDARD = 'standard';
    case EXPRESS = 'express';
    case ECONOMY = 'economy';
    case OVERNIGHT = 'overnight';
    case SAME_DAY = 'same_day';
    case PICKUP_POINT = 'pickup_point';
    case LOCKER = 'locker';
    case SATURDAY_DELIVERY = 'saturday_delivery';
    case EVENING_DELIVERY = 'evening_delivery';
    case WEEKEND_DELIVERY = 'weekend_delivery';

    /**
     * Get service display name
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::STANDARD => 'Standard',
            self::EXPRESS => 'Express',
            self::ECONOMY => 'Ekonomiczny',
            self::OVERNIGHT => 'Overnight',
            self::SAME_DAY => 'Tego samego dnia',
            self::PICKUP_POINT => 'Punkt odbioru',
            self::LOCKER => 'Paczkomat',
            self::SATURDAY_DELIVERY => 'Doręczenie w sobotę',
            self::EVENING_DELIVERY => 'Doręczenie wieczorne',
            self::WEEKEND_DELIVERY => 'Doręczenie w weekend',
        };
    }

    /**
     * Get typical delivery time in business days
     */
    public function getDeliveryTime(): string
    {
        return match ($this) {
            self::SAME_DAY => '0 dni',
            self::OVERNIGHT => '1 dzień',
            self::EXPRESS => '1-2 dni',
            self::STANDARD => '2-3 dni',
            self::PICKUP_POINT => '2-3 dni',
            self::LOCKER => '1-2 dni',
            self::ECONOMY => '3-5 dni',
            self::SATURDAY_DELIVERY => '1-2 dni',
            self::EVENING_DELIVERY => '1-2 dni',
            self::WEEKEND_DELIVERY => '1-2 dni',
        };
    }

    /**
     * Check if service requires pickup point selection
     */
    public function requiresPickupPoint(): bool
    {
        return match ($this) {
            self::PICKUP_POINT, self::LOCKER => true,
            default => false,
        };
    }

    /**
     * Check if service supports cash on delivery
     */
    public function supportsCashOnDelivery(): bool
    {
        return match ($this) {
            self::STANDARD, self::EXPRESS, self::PICKUP_POINT, self::LOCKER, self::SATURDAY_DELIVERY => true,
            default => false,
        };
    }

    /**
     * Get relative cost multiplier (1.0 = standard cost)
     */
    public function getCostMultiplier(): float
    {
        return match ($this) {
            self::ECONOMY => 0.8,
            self::STANDARD => 1.0,
            self::PICKUP_POINT => 0.9,
            self::LOCKER => 0.85,
            self::EXPRESS => 1.5,
            self::OVERNIGHT => 2.0,
            self::SAME_DAY => 3.0,
            self::SATURDAY_DELIVERY => 1.3,
            self::EVENING_DELIVERY => 1.4,
            self::WEEKEND_DELIVERY => 1.6,
        };
    }

    /**
     * Check if service is premium (higher cost/priority)
     */
    public function isPremium(): bool
    {
        return match ($this) {
            self::EXPRESS, self::OVERNIGHT, self::SAME_DAY, self::SATURDAY_DELIVERY,
            self::EVENING_DELIVERY, self::WEEKEND_DELIVERY => true,
            default => false,
        };
    }

    /**
     * Get service priority for sorting (lower = higher priority)
     */
    public function getPriority(): int
    {
        return match ($this) {
            self::SAME_DAY => 1,
            self::OVERNIGHT => 2,
            self::EXPRESS => 3,
            self::SATURDAY_DELIVERY, self::EVENING_DELIVERY, self::WEEKEND_DELIVERY => 4,
            self::STANDARD => 5,
            self::PICKUP_POINT, self::LOCKER => 6,
            self::ECONOMY => 7,
        };
    }

    /**
     * Map InPost service to universal service type
     */
    public static function fromInPostService(string $inpostService): self
    {
        return match (strtolower($inpostService)) {
            'inpost_locker_standard' => self::LOCKER,
            'inpost_locker_express' => self::LOCKER,
            'inpost_courier_standard' => self::STANDARD,
            'inpost_courier_express' => self::EXPRESS,
            'inpost_courier_palette' => self::STANDARD,
            default => self::STANDARD,
        };
    }
}