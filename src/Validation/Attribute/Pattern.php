<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation\Attribute;

use Attribute;
use Override;

/**
 * Validates that a string property value matches a regular expression pattern.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Pattern implements ConstraintInterface
{
    /**
     * @param string $pattern Regular expression pattern (including delimiters).
     * @param string $message Custom validation violation message.
     */
    public function __construct(
        private string $pattern,
        private string $message = 'This value is invalid.',
    ) {}

    #[Override]
    public function validate(mixed $value, string $property): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value)) {
            return 'This value must be a string.';
        }

        if (preg_match($this->pattern, $value) !== 1) {
            return strtr($this->message, [
                '{property}' => $property,
                '{pattern}' => $this->pattern,
                '{value}' => $value,
            ]);
        }

        return null;
    }
}
