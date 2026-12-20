<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation\Attribute;

use Attribute;
use Countable;
use Override;

/**
 * Validates string length or array/Countable element count within specified min and max bounds.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Length implements ConstraintInterface
{
    /**
     * @param int|null    $min     Minimum allowable length or count.
     * @param int|null    $max     Maximum allowable length or count.
     * @param string|null $message Custom validation violation message.
     */
    public function __construct(
        private ?int $min = null,
        private ?int $max = null,
        private ?string $message = null,
    ) {}

    #[Override]
    public function validate(mixed $value, string $property): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $length = mb_strlen($value);
            $unit = 'characters';
        } elseif (is_array($value) || $value instanceof Countable) {
            $length = count($value);
            $unit = 'items';
        } else {
            return 'This value must be a string, array, or Countable object.';
        }

        $placeholders = [
            '{property}' => $property,
            '{unit}' => $unit,
            '{length}' => (string) $length,
            '{min}' => (string) $this->min,
            '{max}' => (string) $this->max,
        ];

        if ($this->min !== null && $length < $this->min) {
            $template = $this->message ?? 'This value should have {min} {unit} or more.';

            return strtr($template, [
                ...$placeholders,
                '{limit}' => (string) $this->min,
            ]);
        }

        if ($this->max !== null && $length > $this->max) {
            $template = $this->message ?? 'This value should have {max} {unit} or less.';

            return strtr($template, [
                ...$placeholders,
                '{limit}' => (string) $this->max,
            ]);
        }

        return null;
    }
}
