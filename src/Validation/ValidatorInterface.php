<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation;

use Lucasbmmn\Framework\Validation\Exception\ValidationException;

/**
 * Contract for validating object properties annotated with ConstraintInterface attributes.
 */
interface ValidatorInterface
{
    /**
     * Validates an object against its property constraints.
     *
     * @param object $object Target object instance to validate.
     *
     * @return array<string, list<string>> Map of property names to their validation error messages.
     */
    public function validate(object $object): array;

    /**
     * Validates an object and throws a ValidationException if violations exist.
     *
     * @param object $object Target object instance to validate.
     *
     * @throws ValidationException When one or more property constraints are violated.
     */
    public function validateOrThrow(object $object): void;
}
