<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation;

use Lucasbmmn\Framework\Validation\Attribute\ConstraintInterface;
use Lucasbmmn\Framework\Validation\Exception\ValidationException;
use Override;
use ReflectionAttribute;
use ReflectionClass;

/**
 * Validates object properties by reflecting on declared ConstraintInterface attributes and collecting violations.
 */
final class Validator implements ValidatorInterface
{
    #[Override]
    public function validate(object $object): array
    {
        $violations = [];
        $reflection = new ReflectionClass($object);

        foreach ($reflection->getProperties() as $property) {
            $propertyName = $property->getName();

            // Extract value safely if initialized
            $value = $property->isInitialized($object) ? $property->getValue($object) : null;

            $attributes = $property->getAttributes(
                ConstraintInterface::class,
                ReflectionAttribute::IS_INSTANCEOF,
            );

            // Execute each declared constraint validator against the property value
            foreach ($attributes as $attributeRef) {
                /** @var ConstraintInterface $constraint */
                $constraint = $attributeRef->newInstance();
                $errorMessage = $constraint->validate($value, $propertyName);

                if ($errorMessage !== null) {
                    $violations[$propertyName][] = $errorMessage;
                }
            }
        }

        return $violations;
    }

    #[Override]
    public function validateOrThrow(object $object): void
    {
        $violations = $this->validate($object);

        if ($violations !== []) {
            throw new ValidationException($violations);
        }
    }
}
