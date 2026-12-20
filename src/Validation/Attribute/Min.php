<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation\Attribute;

use Attribute;
use Override;

/**
 * Validates that a numeric property value is greater than or equal to a minimum limit.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Min implements ConstraintInterface
{
    /**
     * @param float|int $value   Minimum allowable numeric value.
     * @param string    $message Custom validation violation message.
     */
    public function __construct(
        private float|int $value,
        private string $message = 'This value should be {value} or more.',
    ) {}

    #[Override]
    public function validate(mixed $value, string $property): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_numeric($value)) {
            return 'This value must be a number.';
        }

        if ($value < $this->value) {
            return strtr($this->message, [
                '{property}' => $property,
                '{value}' => (string) $this->value,
                '{min}' => (string) $this->value,
                '{limit}' => (string) $this->value,
            ]);
        }

        return null;
    }
}
