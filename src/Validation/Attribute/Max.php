<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation\Attribute;

use Attribute;
use Override;

/**
 * Validates that a numeric property value is lower than or equal to a minimum limit.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Max implements ConstraintInterface
{
    /**
     * @param float|int   $value   Maximum allowable numeric value.
     * @param string|null $message Custom validation violation message.
     */
    public function __construct(
        private float|int $value,
        private ?string $message = null,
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

        if ($value > $this->value) {
            $template = $this->message ?? 'This value should be {value} or less.';

            return strtr($template, [
                '{property}' => $property,
                '{value}' => (string) $this->value,
                '{max}' => (string) $this->value,
                '{limit}' => (string) $this->value,
            ]);
        }

        return null;
    }
}
