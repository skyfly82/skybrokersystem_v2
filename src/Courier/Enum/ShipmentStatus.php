<?php

declare(strict_types=1);

namespace App\Courier\Enum;

/**
 * Universal shipment status enumeration
 *
 * Provides standardized status mapping across all courier services
 */
enum ShipmentStatus: string
{
    // Pre-dispatch statuses
    case CREATED = 'created';
    case CONFIRMED = 'confirmed';
    case PREPARED = 'prepared';
    case READY_FOR_PICKUP = 'ready_for_pickup';

    // Legacy dispatch
    case DISPATCHED = 'dispatched';

    // In-transit statuses
    case COLLECTED = 'collected';
    case IN_TRANSIT = 'in_transit';
    case IN_SORTING_CENTER = 'in_sorting_center';
    case OUT_FOR_DELIVERY = 'out_for_delivery';

    // Delivery attempts
    case DELIVERY_ATTEMPTED = 'delivery_attempted';
    case AWAITING_PICKUP = 'awaiting_pickup';
    case REDIRECTED = 'redirected';

    // Final statuses
    case DELIVERED = 'delivered';
    case PICKED_UP = 'picked_up';
    case RETURNED = 'returned';
    case RETURNED_TO_SENDER = 'returned_to_sender';
    case CANCELLED = 'cancelled';
    case LOST = 'lost';
    case DAMAGED = 'damaged';

    // Legacy/current statuses to maintain compatibility
    case FAILED_DELIVERY = 'failed_delivery';
    case DELAYED = 'delayed';

    // Special statuses
    case CUSTOMS_CLEARANCE = 'customs_clearance';
    case ON_HOLD = 'on_hold';
    case EXCEPTION = 'exception';
    case UNKNOWN = 'unknown';

    /**
     * Get human-readable status description
     */
    public function getDescription(): string
    {
        return match ($this) {
            // Pre-dispatch
            self::CREATED => 'Przesyłka utworzona',
            self::CONFIRMED => 'Przesyłka potwierdzona',
            self::PREPARED => 'Przesyłka przygotowana',
            self::READY_FOR_PICKUP => 'Gotowa do odbioru przez kuriera',
            self::DISPATCHED => 'Przesyłka nadana',

            // In-transit
            self::COLLECTED => 'Odebrana przez kuriera',
            self::IN_TRANSIT => 'W transporcie',
            self::IN_SORTING_CENTER => 'W sortowni',
            self::OUT_FOR_DELIVERY => 'W doręczeniu',

            // Delivery attempts
            self::DELIVERY_ATTEMPTED => 'Próba doręczenia',
            self::AWAITING_PICKUP => 'Oczekuje na odbiór',
            self::REDIRECTED => 'Przekierowana',

            // Final statuses
            self::DELIVERED => 'Dostarczona',
            self::PICKED_UP => 'Odebrana',
            self::RETURNED => 'Zwrócona',
            self::RETURNED_TO_SENDER => 'Zwrócona do nadawcy',
            self::CANCELLED => 'Anulowana',
            self::LOST => 'Zgubiona',
            self::DAMAGED => 'Uszkodzona',

            // Legacy/current
            self::FAILED_DELIVERY => 'Nieudane doręczenie',
            self::DELAYED => 'Opóźniona',

            // Special
            self::CUSTOMS_CLEARANCE => 'Odprawa celna',
            self::ON_HOLD => 'Wstrzymana',
            self::EXCEPTION => 'Wyjątek w doręczeniu',
            self::UNKNOWN => 'Status nieznany',
        };
    }

    /**
     * Check if status indicates shipment is in progress
     */
    public function isInProgress(): bool
    {
        return match ($this) {
            self::CONFIRMED, self::DISPATCHED, self::IN_TRANSIT, self::OUT_FOR_DELIVERY, self::READY_FOR_PICKUP => true,
            default => false,
        };
    }

    /**
     * Check if status indicates shipment is completed
     */
    public function isCompleted(): bool
    {
        return match ($this) {
            self::DELIVERED, self::PICKED_UP => true,
            default => false,
        };
    }

    /**
     * Check if status indicates shipment has failed
     */
    public function isFailed(): bool
    {
        return match ($this) {
            self::CANCELLED, self::FAILED_DELIVERY, self::RETURNED, self::EXCEPTION => true,
            default => false,
        };
    }

    /**
     * Check if status allows cancellation
     */
    public function canBeCancelled(): bool
    {
        return match ($this) {
            self::CREATED, self::CONFIRMED => true,
            default => false,
        };
    }

    /**
     * Get status priority for sorting (lower = higher priority)
     */
    public function getPriority(): int
    {
        return match ($this) {
            self::EXCEPTION, self::FAILED_DELIVERY => 1,
            self::DELAYED => 2,
            self::OUT_FOR_DELIVERY, self::READY_FOR_PICKUP => 3,
            self::IN_TRANSIT => 4,
            self::DISPATCHED => 5,
            self::CONFIRMED => 6,
            self::CREATED => 7,
            self::DELIVERED, self::PICKED_UP => 8,
            self::CANCELLED, self::RETURNED => 9,
            self::UNKNOWN => 10,
        };
    }

    /**
     * Map InPost status to universal status
     */
    public static function fromInPostStatus(string $inpostStatus): self
    {
        return match (strtolower($inpostStatus)) {
            'created', 'offer_selected' => self::CREATED,
            'confirmed' => self::CONFIRMED,
            'dispatched_by_sender' => self::DISPATCHED,
            'collected_from_sender' => self::IN_TRANSIT,
            'taken_by_courier' => self::IN_TRANSIT,
            'adopted_at_sorting_center' => self::IN_TRANSIT,
            'sent_from_sorting_center' => self::IN_TRANSIT,
            'adopted_at_source_branch' => self::IN_TRANSIT,
            'sent_from_source_branch' => self::IN_TRANSIT,
            'out_for_delivery' => self::OUT_FOR_DELIVERY,
            'ready_to_pickup' => self::READY_FOR_PICKUP,
            'pickup_time_expired' => self::FAILED_DELIVERY,
            'delivered' => self::DELIVERED,
            'picked_up' => self::PICKED_UP,
            'returned_to_sender' => self::RETURNED,
            'cancelled' => self::CANCELLED,
            default => self::UNKNOWN,
        };
    }

    /**
     * Get CSS class for status display
     */
    public function getCssClass(): string
    {
        return match ($this) {
            self::CREATED => 'status-created',
            self::CONFIRMED => 'status-confirmed',
            self::DISPATCHED => 'status-dispatched',
            self::IN_TRANSIT => 'status-in-transit',
            self::OUT_FOR_DELIVERY => 'status-out-for-delivery',
            self::READY_FOR_PICKUP => 'status-ready-pickup',
            self::DELIVERED, self::PICKED_UP => 'status-success',
            self::CANCELLED, self::RETURNED => 'status-cancelled',
            self::FAILED_DELIVERY, self::EXCEPTION => 'status-error',
            self::DELAYED => 'status-warning',
            self::UNKNOWN => 'status-unknown',
        };
    }
}