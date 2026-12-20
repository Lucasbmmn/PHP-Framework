<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Property;

use BackedEnum;
use Lucasbmmn\Framework\Property\Exception\PropertyBindingException;
use Override;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use Stringable;
use UnitEnum;

/**
 * Casts raw configuration values into scalars, BackedEnums, UnitEnums, and nested hydrated property objects.
 */
final readonly class PropertyValueCaster implements PropertyValueCasterInterface
{
    #[Override]
    public function castValue(
        mixed $value,
        ?ReflectionType $type,
        array $rootConfig,
        PropertyHydratorInterface $hydrator,
    ): mixed {
        if ($type === null) {
            return $value;
        }

        if ($type instanceof ReflectionUnionType) {
            return $this->castUnionValue($value, $type, $hydrator);
        }

        return $type instanceof ReflectionNamedType
            ? $this->castNamedValue($value, $type, $hydrator)
            : $value;
    }

    /**
     * Attempts casting against each member type of a union type until one succeeds.
     *
     * @param mixed                     $value    Raw configuration value.
     * @param ReflectionUnionType       $type     Reflection union type.
     * @param PropertyHydratorInterface $hydrator Hydrator for nested objects.
     *
     * @return mixed Cast value matching a union candidate.
     *
     * @throws PropertyBindingException When no candidate type successfully casts the value.
     */
    private function castUnionValue(
        mixed $value,
        ReflectionUnionType $type,
        PropertyHydratorInterface $hydrator,
    ): mixed {
        $result = $value;
        $resolved = false;

        foreach ($type->getTypes() as $subType) {
            if (!$resolved && $subType instanceof ReflectionNamedType) {
                try {
                    $result = $this->castNamedValue($value, $subType, $hydrator);
                    $resolved = true;
                } catch (PropertyBindingException) {
                    // Ignore failure for this union candidate and try the next subtype
                }
            }
        }

        if (!$resolved) {
            $valType = get_debug_type($value);
            $unionTypes = (string) $type;

            throw new PropertyBindingException("Cannot cast value of type '$valType' to union type '$unionTypes'.");
        }

        return $result;
    }

    /**
     * Casts a value to a specific named reflection type.
     *
     * @param mixed                     $value    Raw configuration value.
     * @param ReflectionNamedType       $type     Reflection named type.
     * @param PropertyHydratorInterface $hydrator Hydrator for nested objects.
     *
     * @return mixed Cast scalar, enum, or hydrated object.
     *
     * @throws PropertyBindingException When casting fails.
     */
    private function castNamedValue(
        mixed $value,
        ReflectionNamedType $type,
        PropertyHydratorInterface $hydrator,
    ): mixed {
        if ($type->isBuiltin()) {
            return $this->castBuiltin($type->getName(), $value);
        }

        return $this->castComplexType($type->getName(), $value, $hydrator);
    }

    /**
     * Casts raw input to a primitive PHP builtin type.
     *
     * @param string $typeName Builtin type name (string, int, float, bool, array).
     * @param mixed  $value    Raw value.
     *
     * @return mixed Cast scalar or array.
     *
     * @throws PropertyBindingException When casting fails.
     */
    private function castBuiltin(string $typeName, mixed $value): mixed
    {
        return match ($typeName) {
            'string' => is_string($value) || is_numeric($value) || $value instanceof Stringable
                ? (string) $value
                : throw new PropertyBindingException(
                    sprintf('Cannot cast value of type "%s" to string.', get_debug_type($value)),
                ),
            'int' => match (true) {
                is_int($value) => $value,
                filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) !== null => (int) filter_var($value, FILTER_VALIDATE_INT),
                default => throw new PropertyBindingException(
                    sprintf('Cannot cast value of type "%s" to int.', get_debug_type($value)),
                ),
            },
            'float' => match (true) {
                is_float($value) || is_int($value) => (float) $value,
                filter_var($value, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE) !== null => (float) filter_var($value, FILTER_VALIDATE_FLOAT),
                default => throw new PropertyBindingException(
                    sprintf('Cannot cast value of type "%s" to float.', get_debug_type($value)),
                ),
            },
            'bool' => match (true) {
                is_bool($value) => $value,
                filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== null => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
                default => throw new PropertyBindingException(
                    sprintf('Cannot cast value of type "%s" to bool.', get_debug_type($value)),
                ),
            },
            'array' => is_array($value)
                ? $value
                : throw new PropertyBindingException(
                    sprintf('Cannot cast value of type "%s" to array.', get_debug_type($value)),
                ),
            default => $value,
        };
    }

    /**
     * Casts raw input to an enum or class type.
     *
     * @param string                    $typeName Class or enum type name.
     * @param mixed                     $value    Raw value.
     * @param PropertyHydratorInterface $hydrator Hydrator for nested objects.
     *
     * @return mixed Instantiated class or enum.
     */
    private function castComplexType(
        string $typeName,
        mixed $value,
        PropertyHydratorInterface $hydrator,
    ): mixed {
        if (!enum_exists($typeName) && !class_exists($typeName)) {
            return $value;
        }

        if ($value instanceof $typeName) {
            return $value;
        }

        return $this->resolveComplexValue($typeName, $value, $hydrator);
    }

    /**
     * Resolves a complex class or enum value from string, factory methods, or associative array.
     *
     * @param string                    $typeName Class or enum type name.
     * @param mixed                     $value    Raw value.
     * @param PropertyHydratorInterface $hydrator Hydrator for nested objects.
     *
     * @return mixed Instantiated class or enum.
     *
     * @throws PropertyBindingException When the value cannot be converted.
     */
    private function resolveComplexValue(
        string $typeName,
        mixed $value,
        PropertyHydratorInterface $hydrator,
    ): mixed {
        $result = $this->castFactoryOrEnum($typeName, $value);
        if ($result !== null) {
            return $result;
        }

        if (class_exists($typeName) && is_array($value)) {
            /** @var class-string<object> $typeName */
            /** @var array<string, mixed> $value */
            return $hydrator->hydrate($typeName, $value);
        }

        $type = get_debug_type($value);

        throw new PropertyBindingException("Cannot cast value of type '$type' to class or enum '$typeName'.");
    }

    /**
     * Attempts to construct an object or enum via fromString, fromName, or enum cases.
     *
     * @param string $typeName Class or enum type name.
     * @param mixed  $value    Raw value.
     *
     * @return mixed Constructed instance or null if not applicable.
     */
    private function castFactoryOrEnum(string $typeName, mixed $value): mixed
    {
        $stringValue = is_string($value) || is_numeric($value) || $value instanceof Stringable ? (string) $value : '';
        if (method_exists($typeName, 'fromString')) {
            return $typeName::fromString($stringValue);
        }

        if (method_exists($typeName, 'fromName')) {
            return $typeName::fromName(strtoupper($stringValue));
        }

        return $this->castEnumInstance($typeName, $value);
    }

    /**
     * Resolves a BackedEnum or UnitEnum case from the given value.
     *
     * @param string $typeName Enum class name.
     * @param mixed  $value    Raw value.
     *
     * @return UnitEnum|null Matched enum instance or null.
     */
    private function castEnumInstance(string $typeName, mixed $value): ?UnitEnum
    {
        $result = null;
        if (is_subclass_of($typeName, BackedEnum::class)) {
            if (is_string($value) || is_int($value)) {
                $result = $typeName::tryFrom($value);
            }
        } elseif (is_subclass_of($typeName, UnitEnum::class)) {
            $result = array_find($typeName::cases(), static fn (UnitEnum $case) => $case->name === $value);
        }

        return $result;
    }
}
