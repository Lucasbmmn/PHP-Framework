<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation\Attribute;

use Attribute;
use Override;

/**
 * Validates that a property value is a valid email address format.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Email implements ConstraintInterface
{
    /**
     * @param string $message Custom validation violation message.
     */
    public function __construct(
        private string $message = 'This value is not a valid email address.',
    ) {}

    #[Override]
    public function validate(mixed $value, string $property): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return strtr($this->message, [
                '{property}' => $property,
                '{value}' => is_scalar($value) ? (string) $value : get_debug_type($value),
            ]);
        }

        return null;
    }
}
