<?php

declare(strict_types=1);

namespace App\Courier\Exception;

use App\Courier\Enum\CourierType;

/**
 * Exception thrown when a courier service feature is not implemented
 */
class CourierNotImplementedException extends CourierException
{
    public function __construct(
        CourierType $courierType,
        string $feature,
        ?\Throwable $previous = null
    ) {
        $message = sprintf(
            'Feature "%s" is not implemented for courier "%s"',
            $feature,
            $courierType->getDisplayName()
        );

        parent::__construct($message, 501, $previous);
        $this->courierType = $courierType;
        $this->metadata = ['feature' => $feature];
    }
}