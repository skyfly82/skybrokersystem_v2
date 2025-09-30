<?php

declare(strict_types=1);

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

/**
 * Validator for postal codes
 */
class PostalCodeValidator extends ConstraintValidator
{
    private const PATTERNS = [
        'PL' => '/^\d{2}-\d{3}$/',
        'DE' => '/^\d{5}$/',
        'FR' => '/^\d{5}$/',
        'GB' => '/^[A-Z]{1,2}[0-9R][0-9A-Z]? [0-9][ABD-HJLNP-UW-Z]{2}$/',
        'US' => '/^\d{5}(-\d{4})?$/',
        'IT' => '/^\d{5}$/',
        'ES' => '/^\d{5}$/',
        'NL' => '/^\d{4} ?[A-Z]{2}$/',
        'BE' => '/^\d{4}$/',
        'AT' => '/^\d{4}$/',
        'CZ' => '/^\d{3} ?\d{2}$/',
        'SK' => '/^\d{3} ?\d{2}$/',
        'HU' => '/^\d{4}$/',
    ];

    public function validate($value, Constraint $constraint): void
    {
        if (!$constraint instanceof PostalCode) {
            throw new UnexpectedTypeException($constraint, PostalCode::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }

        $pattern = self::PATTERNS[$constraint->country] ?? null;

        if ($pattern === null) {
            // For unsupported countries, just check basic format
            if (!preg_match('/^[A-Z0-9\s-]{3,10}$/i', $value)) {
                $this->context->buildViolation($constraint->message)
                    ->setParameter('{{ value }}', $value)
                    ->addViolation();
            }
            return;
        }

        if (!preg_match($pattern, $value)) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', $value)
                ->addViolation();
        }
    }
}