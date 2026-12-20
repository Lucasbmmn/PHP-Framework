<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation\Attribute;

/**
 * Contract for validation constraint attributes applied to object properties.
 */
interface ConstraintInterface
{
    /**
     * Validates a value for a given property.
     *
     * @param mixed  $value    Property value to validate.
     * @param string $property Property name being validated.
     *
     * @return string|null Error message string if invalid, or null if valid.
     */
    public function validate(mixed $value, string $property): ?string;
}
