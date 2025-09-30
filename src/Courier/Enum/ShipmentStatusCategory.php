<?php

declare(strict_types=1);

namespace App\Courier\Enum;

/**
 * Categories for grouping shipment statuses
 */
enum ShipmentStatusCategory: string
{
    case PREPARING = 'preparing';
    case IN_TRANSIT = 'in_transit';
    case DELIVERY_ISSUE = 'delivery_issue';
    case DELIVERED = 'delivered';
    case FAILED = 'failed';
    case EXCEPTION = 'exception';

    /**
     * Get display name
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::PREPARING => 'Preparing',
            self::IN_TRANSIT => 'In Transit',
            self::DELIVERY_ISSUE => 'Delivery Issue',
            self::DELIVERED => 'Delivered',
            self::FAILED => 'Failed',
            self::EXCEPTION => 'Exception',
        };
    }

    /**
     * Get Polish display name
     */
    public function getPolishDisplayName(): string
    {
        return match ($this) {
            self::PREPARING => 'Przygotowywanie',
            self::IN_TRANSIT => 'W transporcie',
            self::DELIVERY_ISSUE => 'Problem z doręczeniem',
            self::DELIVERED => 'Dostarczone',
            self::FAILED => 'Niepowodzenie',
            self::EXCEPTION => 'Wyjątek',
        };
    }

    /**
     * Get icon for category
     */
    public function getIcon(): string
    {
        return match ($this) {
            self::PREPARING => 'package',
            self::IN_TRANSIT => 'truck',
            self::DELIVERY_ISSUE => 'exclamation-triangle',
            self::DELIVERED => 'check-circle',
            self::FAILED => 'times-circle',
            self::EXCEPTION => 'exclamation-circle',
        };
    }

    /**
     * Get color for category
     */
    public function getColor(): string
    {
        return match ($this) {
            self::PREPARING => '#6B7280',
            self::IN_TRANSIT => '#3B82F6',
            self::DELIVERY_ISSUE => '#F59E0B',
            self::DELIVERED => '#10B981',
            self::FAILED => '#EF4444',
            self::EXCEPTION => '#DC2626',
        };
    }
}