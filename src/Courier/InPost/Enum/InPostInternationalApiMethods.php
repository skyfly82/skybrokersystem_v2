<?php

declare(strict_types=1);

namespace App\Courier\InPost\Enum;

class InPostInternationalApiMethods
{
    public const GET_TOKEN = 'realms/external/protocol/openid-connect/token';
    public const GET_LABEL = 'shipments/%s/label';
    public const GET_POINTS = 'points';
    public const POST_SHIPMENT_POINT_TO_POINT = 'shipments/point-to-point';
    public const POST_SHIPMENT_ADDRESS_TO_POINT = 'shipments/address-to-point';
    public const POST_PICKUP = 'one-time-pickups';
    public const GET_TRACKING = 'tracking/parcels?trackingNumbers=%s&marketForCustomization=pl&marketForFiltering=pl';
}