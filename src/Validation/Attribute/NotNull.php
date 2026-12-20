<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation\Attribute;

use Attribute;
use Override;

/**
 * Validates that a property value is not null.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class NotNull implements ConstraintInterface
{
    /**
     * @param string $message Custom validation violation message.
     */
    public function __construct(
        private string $message = 'This value should not be null.',
    ) {}

    #[Override]
    public function validate(mixed $value, string $property): ?string
    {
        if ($value === null) {
            return strtr($this->message, [
                '{property}' => $property,
            ]);
        }

        return null;
    }
}
