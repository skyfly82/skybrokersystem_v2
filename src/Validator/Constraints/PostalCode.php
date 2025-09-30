<?php

declare(strict_types=1);

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * Constraint for validating postal codes
 */
#[\Attribute]
class PostalCode extends Constraint
{
    public string $message = 'The value "{{ value }}" is not a valid postal code.';
    public string $country = 'PL';

    public function __construct(
        string $country = 'PL',
        string $message = null,
        array $groups = null,
        mixed $payload = null
    ) {
        parent::__construct([], $groups, $payload);

        $this->country = $country;
        if ($message !== null) {
            $this->message = $message;
        }
    }
}