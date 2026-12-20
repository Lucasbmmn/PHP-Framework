<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation\Attribute;

use Attribute;
use Override;

/**
 * Validates that a property value is not blank (not null, not empty string, and not empty array).
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class NotBlank implements ConstraintInterface
{
    /**
     * @param string $message Custom validation violation message.
     */
    public function __construct(
        private string $message = 'This value should not be blank.',
    ) {}

    #[Override]
    public function validate(mixed $value, string $property): ?string
    {
        $isBlank = $value === null
            || (is_string($value) && trim($value) === '')
            || (is_array($value) && count($value) === 0);

        if ($isBlank) {
            return strtr($this->message, [
                '{property}' => $property,
            ]);
        }

        return null;
    }
}
