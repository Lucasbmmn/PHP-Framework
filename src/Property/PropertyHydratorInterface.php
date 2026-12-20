<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Property;

use Lucasbmmn\Framework\Property\Exception\PropertyBindingException;

/**
 * Contract for hydrating strongly typed configuration property classes from raw configuration arrays.
 */
interface PropertyHydratorInterface
{
    /**
     * Hydrates a property class instance from the given configuration array.
     *
     * @template T of object
     *
     * @param class-string<T>      $propertyClass Target property class name to instantiate and populate.
     * @param array<string, mixed> $config        Raw configuration array containing property values.
     *
     * @return T Instantiated and hydrated property object.
     *
     * @throws PropertyBindingException If required configuration values are missing or cannot be bound.
     */
    public function hydrate(string $propertyClass, array $config): object;
}
