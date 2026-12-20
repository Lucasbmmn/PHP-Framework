<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;
use Lucasbmmn\Framework\Property\Exception\PropertyBindingException;
use Override;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionParameter;

/**
 * Hydrates strongly typed configuration property objects from configuration arrays using reflection.
 *
 * Scopes configuration trees to property prefixes, matches constructor parameter names,
 * and casts nested values to their target types.
 */
final readonly class PropertyHydrator implements PropertyHydratorInterface
{
    /**
     * @param ConfigPathResolverInterface  $pathResolver Configuration path resolver.
     * @param PropertyValueCasterInterface $valueCaster  Value type caster.
     */
    public function __construct(
        private ConfigPathResolverInterface $pathResolver,
        private PropertyValueCasterInterface $valueCaster,
    ) {}

    #[Override]
    public function hydrate(string $propertyClass, array $config): object
    {
        if (!class_exists($propertyClass) && !interface_exists($propertyClass) && !trait_exists($propertyClass) && !enum_exists($propertyClass)) {
            throw new PropertyBindingException("Cannot hydrate non-existent class '$propertyClass'.");
        }

        $reflectionClass = new ReflectionClass($propertyClass);

        if ($reflectionClass->isAbstract() || $reflectionClass->isInterface() || $reflectionClass->isTrait() || $reflectionClass->isEnum()) {
            throw new PropertyBindingException("Cannot hydrate abstract class, interface, trait, or enum '$propertyClass'.");
        }

        $classPrefix = null;
        $classAttributes = $reflectionClass->getAttributes(Property::class, ReflectionAttribute::IS_INSTANCEOF);
        if ($classAttributes !== []) {
            /** @var Property $propAttr */
            $propAttr = $classAttributes[0]->newInstance();
            $classPrefix = $propAttr->getPath();
        }

        $scopedConfig = $this->pathResolver->resolveClassScope($config, $classPrefix);

        $constructor = $reflectionClass->getConstructor();
        if ($constructor === null) {
            return new $propertyClass();
        }

        $args = [];
        foreach ($constructor->getParameters() as $parameter) {
            $args[] = $this->resolveParameterValue($parameter, $scopedConfig, $config, $propertyClass);
        }

        return new $propertyClass(...$args);
    }

    /**
     * Resolves and casts an individual constructor parameter value from configuration scopes.
     *
     * @param ReflectionParameter  $parameter     Constructor parameter reflection.
     * @param array<string, mixed> $scopedConfig  Scoped configuration slice.
     * @param array<string, mixed> $rootConfig    Full root configuration array.
     * @param class-string         $propertyClass Target property class name.
     *
     * @return mixed Resolved value matching the parameter type.
     *
     * @throws PropertyBindingException When a required value is missing or invalid.
     */
    private function resolveParameterValue(
        ReflectionParameter $parameter,
        array $scopedConfig,
        array $rootConfig,
        string $propertyClass,
    ): mixed {
        $paramName = $parameter->getName();
        $paramPath = null;

        $paramAttributes = $parameter->getAttributes(Property::class, ReflectionAttribute::IS_INSTANCEOF);
        if ($paramAttributes !== []) {
            /** @var Property $attr */
            $attr = $paramAttributes[0]->newInstance();
            $paramPath = $attr->getPath();
        }

        if ($paramPath === null || $paramPath === '') {
            $paramPath = $this->toSnakeCase($paramName);
        }

        $found = false;
        $value = $this->pathResolver->getValueByPath($scopedConfig, $paramPath, $found);

        if (!$found) {
            $value = $this->pathResolver->getValueByPath($rootConfig, $paramPath, $found);
        }

        if (!$found) {
            return $this->resolveMissingValue($parameter, $paramName, $propertyClass, $paramPath);
        }

        if ($value === null) {
            return $this->resolveNullValue($parameter, $paramName, $propertyClass, $paramPath);
        }

        return $this->valueCaster->castValue($value, $parameter->getType(), $rootConfig, $this);
    }

    /**
     * Resolves a missing configuration parameter using its default value or nullability.
     *
     * @param ReflectionParameter $parameter     Reflection parameter.
     * @param string              $paramName     Parameter name.
     * @param class-string        $propertyClass Target property class name.
     * @param string              $paramPath     Expected configuration path.
     *
     * @return mixed Default or null value.
     *
     * @throws PropertyBindingException When the parameter is required and non-nullable.
     */
    private function resolveMissingValue(
        ReflectionParameter $parameter,
        string $paramName,
        string $propertyClass,
        string $paramPath,
    ): mixed {
        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        if ($this->allowsNull($parameter)) {
            return null;
        }

        throw new PropertyBindingException(
            "Missing required configuration value for property '$paramName' in class '$propertyClass' (expected at path '$paramPath').",
        );
    }

    /**
     * Resolves null values for a parameter based on nullability or default value.
     *
     * @param ReflectionParameter $parameter     Reflection parameter.
     * @param string              $paramName     Parameter name.
     * @param class-string        $propertyClass Target property class name.
     * @param string              $paramPath     Expected configuration path.
     *
     * @return mixed Null or default value.
     *
     * @throws PropertyBindingException When null is not permitted for the parameter.
     */
    private function resolveNullValue(
        ReflectionParameter $parameter,
        string $paramName,
        string $propertyClass,
        string $paramPath,
    ): mixed {
        if ($this->allowsNull($parameter)) {
            return null;
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        throw new PropertyBindingException(
            "Configuration value for property '$paramName' in class '$propertyClass' (path '$paramPath') is null, but the parameter is not nullable.",
        );
    }

    /**
     * Checks if the parameter type allows null.
     *
     * @param ReflectionParameter $parameter Reflection parameter.
     *
     * @return bool True if nullable or untyped.
     */
    private function allowsNull(ReflectionParameter $parameter): bool
    {
        return $parameter->getType()?->allowsNull() ?? true;
    }

    /**
     * Converts a camelCase string to snake_case.
     *
     * @param string $name Identifier name.
     *
     * @return string snake_case identifier.
     */
    private function toSnakeCase(string $name): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
    }
}
