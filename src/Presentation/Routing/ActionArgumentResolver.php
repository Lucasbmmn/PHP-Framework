<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Routing;

use BackedEnum;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Override;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;
use Stringable;
use Traversable;
use ValueError;

/**
 * Resolves method arguments for controller actions by matching parameter names and types against request attributes.
 *
 * Supports PSR-7 ServerRequestInterface injection, route attribute type-casting (scalars, BackedEnums, union types),
 * and parameter default values.
 */
final readonly class ActionArgumentResolver implements ActionArgumentResolverInterface
{
    #[Override]
    public function resolveArguments(object $controller, string $method, ServerRequestInterface $request): array
    {
        try {
            $reflectionMethod = new ReflectionMethod($controller, $method);
        } catch (ReflectionException $e) {
            $controllerClass = $controller::class;

            throw new InvalidArgumentException(
                "Action method $controllerClass::$method() does not exist.",
                previous: $e,
            );
        }

        $parameters = $reflectionMethod->getParameters();

        /** @var array<string, mixed> $attributes */
        $attributes = $request->getAttributes();
        $resolved = [];

        foreach ($parameters as $param) {
            $resolved[] = $this->resolveParameter($param, $request, $attributes, $controller, $method);
        }

        return $resolved;
    }

    /**
     * Resolves a single action parameter from request attributes, request instance, or default values.
     *
     * @param ReflectionParameter    $param      Parameter reflection metadata.
     * @param ServerRequestInterface $request    Current HTTP request.
     * @param array<string, mixed>   $attributes Attributes extracted from route parameters.
     * @param object                 $controller Target controller instance.
     * @param string                 $method     Controller action method name.
     *
     * @return mixed Resolved value matching the parameter.
     */
    private function resolveParameter(
        ReflectionParameter $param,
        ServerRequestInterface $request,
        array $attributes,
        object $controller,
        string $method,
    ): mixed {
        $paramName = $param->getName();
        $type = $param->getType();

        if (self::isRequestType($type) || ($paramName === 'request' && ($type === null || $type->allowsNull()))) {
            return $request;
        }

        foreach ($this->getParameterNameCandidates($paramName) as $candidate) {
            if (array_key_exists($candidate, $attributes)) {
                return $this->castValue($attributes[$candidate], $type, $paramName);
            }
        }

        return $this->resolveDefaultOrNull($param, $controller, $method);
    }

    /**
     * Generates lookup key variants (exact, camelCase, snake_case, kebab-case) for an action parameter name.
     *
     * @param string $name Parameter name.
     *
     * @return list<string> Unique list of key candidates.
     */
    private function getParameterNameCandidates(string $name): array
    {
        $snake = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
        $kebab = str_replace('_', '-', $snake);
        $camel = str_replace(['_', '-'], ' ', $name)
            |> ucwords(...)
            |> (static fn (string $s): string => str_replace(' ', '', $s))
            |> lcfirst(...);

        return array_values(array_unique([$name, $camel, $snake, $kebab]));
    }

    /**
     * Resolves default or null value for parameter, throwing if missing and non-nullable.
     *
     * @param ReflectionParameter $param      Parameter reflection metadata.
     * @param object              $controller Target controller instance.
     * @param string              $method     Controller action method name.
     *
     * @return mixed Default or null value.
     *
     * @throws InvalidArgumentException When the parameter cannot be resolved.
     */
    private function resolveDefaultOrNull(
        ReflectionParameter $param,
        object $controller,
        string $method,
    ): mixed {
        if ($param->isDefaultValueAvailable()) {
            return $param->getDefaultValue();
        }

        if ($param->allowsNull()) {
            return null;
        }

        $controllerClass = $controller::class;

        throw new InvalidArgumentException(
            "Cannot resolve argument '\${$param->getName()}' for action $controllerClass::$method(). No matching route parameter found.",
        );
    }

    /**
     * Checks whether the given reflection type matches or extends ServerRequestInterface.
     *
     * @param ReflectionType|null $type Reflection type to test.
     *
     * @return bool True if type is compatible with ServerRequestInterface, false otherwise.
     */
    private static function isRequestType(?ReflectionType $type): bool
    {
        if ($type instanceof ReflectionNamedType) {
            $name = $type->getName();

            return $name === ServerRequestInterface::class
                || is_subclass_of($name, ServerRequestInterface::class)
                || is_a($name, ServerRequestInterface::class, true)
                || is_a(ServerRequestInterface::class, $name, true);
        }

        if ($type instanceof ReflectionUnionType) {
            return array_any($type->getTypes(), static fn (ReflectionType $subType): bool => self::isRequestType($subType));
        }

        return false;
    }

    /**
     * Casts a raw attribute value to match the parameter reflection type.
     *
     * @param mixed               $value     Raw input attribute value.
     * @param ReflectionType|null $type      Target parameter type.
     * @param string              $paramName Parameter name for error reporting.
     *
     * @return mixed Converted/cast value.
     */
    private function castValue(mixed $value, ?ReflectionType $type, string $paramName): mixed
    {
        if ($value === null || $type === null) {
            return $value;
        }

        if ($type instanceof ReflectionNamedType) {
            return $this->castToNamedType($value, $type, $paramName);
        }

        return $type instanceof ReflectionUnionType
            ? $this->castToUnionType($value, $type, $paramName)
            : $value;
    }

    /**
     * Casts a raw value to a specific named reflection type (scalar, array, BackedEnum, etc.).
     *
     * @param mixed               $value     Raw input value.
     * @param ReflectionNamedType $type      Named type definition.
     * @param string              $paramName Parameter name for error reporting.
     *
     * @return mixed Cast scalar, array, or enum instance.
     *
     * @throws InvalidArgumentException When the value cannot be converted to the target type or enum.
     */
    private function castToNamedType(mixed $value, ReflectionNamedType $type, string $paramName): mixed
    {
        $typeName = $type->getName();

        if ($type->isBuiltin()) {
            return $this->castBuiltinType($value, $typeName, $paramName);
        }

        if (enum_exists($typeName) && is_subclass_of($typeName, BackedEnum::class)) {
            return $this->castEnumType($value, $typeName);
        }

        return $value;
    }

    /**
     * Casts a raw value to a built-in PHP type, validating strict compatibility.
     *
     * @param mixed  $value     Raw input value.
     * @param string $typeName  Built-in type name.
     * @param string $paramName Parameter name for error reporting.
     *
     * @return mixed Cast value matching target type.
     *
     * @throws InvalidArgumentException When the value cannot be safely converted to the requested type.
     */
    private function castBuiltinType(mixed $value, string $typeName, string $paramName): mixed
    {
        $displayValue = is_scalar($value) ? (string) $value : get_debug_type($value);

        return match ($typeName) {
            'int' => $this->castInt($value, $displayValue, $paramName),
            'float' => $this->castFloat($value, $displayValue, $paramName),
            'bool' => $this->castBool($value, $displayValue, $paramName),
            'string' => is_string($value) || is_numeric($value) || $value instanceof Stringable
                ? (string) $value
                : throw new InvalidArgumentException("Invalid value of type '" . get_debug_type($value) . "' for parameter \$$paramName for parameter of type string."),
            'array' => match (true) {
                is_array($value) => $value,
                $value instanceof Traversable => iterator_to_array($value),
                default => throw new InvalidArgumentException("Invalid value of type '" . get_debug_type($value) . "' for parameter \$$paramName for parameter of type array."),
            },
            default => $value,
        };
    }

    /**
     * Casts a raw value to an integer, rejecting invalid non-numeric inputs.
     *
     * @param mixed  $value        Raw input value.
     * @param string $displayValue String representation for error reporting.
     * @param string $paramName    Parameter name for error reporting.
     *
     * @return int Parsed integer.
     *
     * @throws InvalidArgumentException When the value cannot be parsed as an integer.
     */
    private function castInt(mixed $value, string $displayValue, string $paramName): int
    {
        if (is_int($value)) {
            return $value;
        }

        $filtered = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) : null;
        if ($filtered === null) {
            throw new InvalidArgumentException("Invalid value '$displayValue' for parameter \$$paramName for parameter of type int.");
        }

        return $filtered;
    }

    /**
     * Casts a raw value to a float, rejecting invalid non-numeric inputs.
     *
     * @param mixed  $value        Raw input value.
     * @param string $displayValue String representation for error reporting.
     * @param string $paramName    Parameter name for error reporting.
     *
     * @return float Parsed float.
     *
     * @throws InvalidArgumentException When the value cannot be parsed as a float.
     */
    private function castFloat(mixed $value, string $displayValue, string $paramName): float
    {
        if (is_float($value) || is_int($value)) {
            return (float) $value;
        }

        $filtered = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE) : null;
        if ($filtered === null) {
            throw new InvalidArgumentException("Invalid value '$displayValue' for parameter \$$paramName for parameter of type float.");
        }

        return $filtered;
    }

    /**
     * Casts a raw value to a boolean, rejecting invalid non-boolean inputs.
     *
     * @param mixed  $value        Raw input value.
     * @param string $displayValue String representation for error reporting.
     * @param string $paramName    Parameter name for error reporting.
     *
     * @return bool Parsed boolean.
     *
     * @throws InvalidArgumentException When the value cannot be parsed as a boolean.
     */
    private function castBool(mixed $value, string $displayValue, string $paramName): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $filtered = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null;
        if ($filtered === null) {
            throw new InvalidArgumentException("Invalid value '$displayValue' for parameter \$$paramName for parameter of type bool.");
        }

        return $filtered;
    }

    /**
     * Casts a raw value to a BackedEnum instance.
     *
     * @param mixed                    $value    Raw input value.
     * @param class-string<BackedEnum> $typeName BackedEnum class name.
     *
     * @return BackedEnum Resolved enum case.
     *
     * @throws InvalidArgumentException When the value is not valid for the target enum.
     */
    private function castEnumType(mixed $value, string $typeName): BackedEnum
    {
        if ($value instanceof $typeName) {
            return $value;
        }

        if (!is_string($value) && !is_int($value)) {
            $type = get_debug_type($value);

            throw new InvalidArgumentException(
                "Invalid value of type '$type' for enum parameter of type $typeName.",
            );
        }

        try {
            return $typeName::from($value);
        } catch (ValueError $e) {
            throw new InvalidArgumentException(
                "Invalid value '$value' for enum parameter of type $typeName.",
                previous: $e,
            );
        }
    }

    /**
     * Casts a raw string/value to the most appropriate type in a union type declaration.
     *
     * @param mixed               $value     Raw input value.
     * @param ReflectionUnionType $unionType Reflection union type definition.
     * @param string|null         $paramName Optional parameter name for error reporting.
     *
     * @return mixed Cast value matching first matching union candidate.
     *
     * @throws InvalidArgumentException When the value does not match and cannot be converted to any union candidate.
     */
    private function castToUnionType(mixed $value, ReflectionUnionType $unionType, ?string $paramName = null): mixed
    {
        $namedTypes = [];
        foreach ($unionType->getTypes() as $type) {
            if ($type instanceof ReflectionNamedType) {
                $namedTypes[$type->getName()] = $type;
            }
        }

        return match (true) {
            isset($namedTypes['int']) && is_numeric($value) && !str_contains((string) $value, '.') => (int) $value,
            isset($namedTypes['float']) && is_numeric($value) => (float) $value,
            isset($namedTypes['bool']) && (is_bool($value) || $value === 'true' || $value === 'false' || $value === '1' || $value === '0') => is_bool($value) ? $value : filter_var($value, FILTER_VALIDATE_BOOLEAN),
            isset($namedTypes['string']) => is_string($value) || is_numeric($value) || $value instanceof Stringable ? (string) $value : '',
            default => $this->resolveUnionDefault($value, $namedTypes, $unionType, $paramName),
        };
    }

    /**
     * Resolves fallthrough union values for objects, enums, nullables, or throws if incompatible.
     *
     * @param mixed                              $value      Raw input value.
     * @param array<string, ReflectionNamedType> $namedTypes Map of candidate type names.
     * @param ReflectionUnionType                $unionType  Full reflection union type.
     * @param string|null                        $paramName  Optional parameter name for error reporting.
     *
     * @return mixed Resolved value matching one of the union types.
     *
     * @throws InvalidArgumentException When the value cannot be mapped to any union candidate.
     */
    private function resolveUnionDefault(
        mixed $value,
        array $namedTypes,
        ReflectionUnionType $unionType,
        ?string $paramName,
    ): mixed {
        if ($value === null && $unionType->allowsNull()) {
            return null;
        }

        if (isset($namedTypes['mixed'])) {
            return $value;
        }

        if (is_object($value)) {
            if (isset($namedTypes['object'])) {
                return $value;
            }
            if (array_any($namedTypes, static fn ($type, $name) => !$type->isBuiltin() && $value instanceof $name)) {
                return $value;
            }
        }

        if (is_array($value) && isset($namedTypes['array'])) {
            return $value;
        }

        foreach ($namedTypes as $name => $type) {
            if (enum_exists($name) && is_subclass_of($name, BackedEnum::class)) {
                if ($value instanceof $name) {
                    return $value;
                }
                if (is_string($value) || is_int($value)) {
                    $enumVal = $name::tryFrom($value);
                    if ($enumVal !== null) {
                        return $enumVal;
                    }
                }
            }
        }

        $displayValue = is_scalar($value) ? (string) $value : get_debug_type($value);
        $paramSuffix = $paramName !== null ? " for parameter '\$$paramName'" : '';

        throw new InvalidArgumentException(
            "Invalid value '$displayValue'$paramSuffix matching union type $unionType.",
        );
    }
}
