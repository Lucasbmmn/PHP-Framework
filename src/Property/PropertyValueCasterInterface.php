<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Property;

use Lucasbmmn\Framework\Property\Exception\PropertyBindingException;
use ReflectionType;

/**
 * Contract for casting raw configuration values to match target reflection types.
 */
interface PropertyValueCasterInterface
{
    /**
     * Casts a configuration value into the expected reflection type.
     *
     * @param mixed                     $value      Raw configuration value.
     * @param ReflectionType|null       $type       Target parameter or property reflection type.
     * @param array<string, mixed>      $rootConfig Full application configuration array.
     * @param PropertyHydratorInterface $hydrator   Hydrator for nested property objects.
     *
     * @return mixed Type-cast value or hydrated object.
     *
     * @throws PropertyBindingException When casting fails or type is unsupported.
     */
    public function castValue(
        mixed $value,
        ?ReflectionType $type,
        array $rootConfig,
        PropertyHydratorInterface $hydrator,
    ): mixed;
}
