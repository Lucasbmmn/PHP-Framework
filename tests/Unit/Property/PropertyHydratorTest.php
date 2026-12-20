<?php

declare(strict_types=1);

namespace Tests\Unit\Property;

use Lucasbmmn\Framework\Infrastructure\Config\Enum\EnvironmentEnum;
use Lucasbmmn\Framework\Property\Attribute\Property;
use Lucasbmmn\Framework\Property\ConfigPathResolver;
use Lucasbmmn\Framework\Property\ConfigPathResolverInterface;
use Lucasbmmn\Framework\Property\Exception\PropertyBindingException;
use Lucasbmmn\Framework\Property\PropertyHydrator;
use Lucasbmmn\Framework\Property\PropertyValueCaster;
use Lucasbmmn\Framework\Property\PropertyValueCasterInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// --- Test Fixtures ---

#[Property('dummy')]
final readonly class DummyBasicProperties
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        #[Property('custom-name')]
        private string $name,
        #[Property('nested.sub-key')]
        private string $subKey,
        private int $timeout = 30,
        private ?string $nullableKey = null,
        private bool $enabled = false,
        private float $rate = 1.0,
        private array $tags = [],
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function getSubKey(): string
    {
        return $this->subKey;
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }

    public function getNullableKey(): ?string
    {
        return $this->nullableKey;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getRate(): float
    {
        return $this->rate;
    }

    /** @return list<string> */
    public function getTags(): array
    {
        return $this->tags;
    }
}

#[Property('strict')]
final readonly class DummyStrictCaseProperties
{
    public function __construct(
        #[Property('CamelCaseKey')]
        private string $camelCaseKey,
        #[Property('kebab-case-key')]
        private string $kebabCaseKey,
    ) {}

    public function getCamelCaseKey(): string
    {
        return $this->camelCaseKey;
    }

    public function getKebabCaseKey(): string
    {
        return $this->kebabCaseKey;
    }
}

#[Property('child')]
final readonly class DummyChildProperties
{
    public function __construct(
        private string $childName = 'default_child',
    ) {}

    public function getChildName(): string
    {
        return $this->childName;
    }
}

#[Property('parent')]
final readonly class DummyParentProperties
{
    public function __construct(
        private string $parentTitle,
        private DummyChildProperties $child,
    ) {}

    public function getParentTitle(): string
    {
        return $this->parentTitle;
    }

    public function getChild(): DummyChildProperties
    {
        return $this->child;
    }
}

#[Property('missing')]
final readonly class DummyMissingRequiredProperties
{
    public function __construct(
        private string $requiredParam,
    ) {}

    public function getRequiredParam(): string
    {
        return $this->requiredParam;
    }
}

#[Property]
final readonly class DummyNoPrefixProperties
{
    public function __construct(
        #[Property('root-key')]
        private string $rootKey,
        private string $rootSnakeKey,
    ) {}

    public function getRootKey(): string
    {
        return $this->rootKey;
    }

    public function getRootSnakeKey(): string
    {
        return $this->rootSnakeKey;
    }
}

final readonly class DummyUnannotatedClass
{
    public function __construct(
        private string $foo = 'bar',
    ) {}

    public function getFoo(): string
    {
        return $this->foo;
    }
}

abstract class DummyAbstractClass {}
interface DummyInterface {}
// @phpstan-ignore trait.unused
trait DummyTrait {}
final class DummyNoConstructor {}

final readonly class DummyNullableNoDefault
{
    public function __construct(
        private ?string $nullableNoDefault,
    ) {}

    public function getNullableNoDefault(): ?string
    {
        return $this->nullableNoDefault;
    }
}

final readonly class DummyExplicitNullRequired
{
    public function __construct(
        private string $requiredField,
    ) {}

    public function getRequiredField(): string
    {
        return $this->requiredField;
    }
}

final readonly class DummyExplicitNullWithDefault
{
    public function __construct(
        private string $defaultField = 'fallback_value',
    ) {}

    public function getDefaultField(): string
    {
        return $this->defaultField;
    }
}

final class DummyUntypedNoDefault
{
    private mixed $untypedNoDefault;

    /**
     * @param mixed $untypedNoDefault
     */
    public function __construct($untypedNoDefault)
    {
        $this->untypedNoDefault = $untypedNoDefault;
    }

    public function getUntypedNoDefault(): mixed
    {
        return $this->untypedNoDefault;
    }
}

#[Property('scope_fallback')]
final readonly class DummyScopeFallbackProperties
{
    public function __construct(
        private string $directKey,
    ) {}

    public function getDirectKey(): string
    {
        return $this->directKey;
    }
}

// --- Test Suite ---

final class PropertyHydratorTest extends TestCase
{
    private PropertyHydrator $hydrator;

    #[Override]
    protected function setUp(): void
    {
        $this->hydrator = new PropertyHydrator(
            new ConfigPathResolver(),
            new PropertyValueCaster(),
        );
    }

    public function testHydrateBasicProperties(): void
    {
        $config = [
            'dummy' => [
                'custom-name' => 'John Doe',
                'nested' => [
                    'sub-key' => 'nested_value',
                ],
                'timeout' => 60,
                'nullable_key' => 'not_null',
                'enabled' => 'true',
                'rate' => '3.14',
                'tags' => ['api', 'v1'],
            ],
        ];

        $props = $this->hydrator->hydrate(DummyBasicProperties::class, $config);

        self::assertSame('John Doe', $props->getName());
        self::assertSame('nested_value', $props->getSubKey());
        self::assertSame(60, $props->getTimeout());
        self::assertSame('not_null', $props->getNullableKey());
        self::assertTrue($props->isEnabled());
        self::assertSame(3.14, $props->getRate());
        self::assertSame(['api', 'v1'], $props->getTags());
    }

    public function testHydrateBasicPropertiesWithDefaultsAndNulls(): void
    {
        $config = [
            'dummy' => [
                'custom-name' => 'Jane Doe',
                'nested' => [
                    'sub-key' => 'sub_val',
                ],
            ],
        ];

        $props = $this->hydrator->hydrate(DummyBasicProperties::class, $config);

        self::assertSame('Jane Doe', $props->getName());
        self::assertSame('sub_val', $props->getSubKey());
        self::assertSame(30, $props->getTimeout());
        self::assertNull($props->getNullableKey());
        self::assertFalse($props->isEnabled());
        self::assertSame(1.0, $props->getRate());
        self::assertSame([], $props->getTags());
    }

    public function testHydrateStrictCaseSensitivity(): void
    {
        $config = [
            'strict' => [
                'CamelCaseKey' => 'camel_val',
                'kebab-case-key' => 'kebab_val',
            ],
        ];

        /** @var DummyStrictCaseProperties $props */
        $props = $this->hydrator->hydrate(DummyStrictCaseProperties::class, $config);

        self::assertSame('camel_val', $props->getCamelCaseKey());
        self::assertSame('kebab_val', $props->getKebabCaseKey());
    }

    public function testHydrateStrictCaseSensitivityFailsWhenCasingDiffers(): void
    {
        $config = [
            'strict' => [
                'camelcasekey' => 'camel_val',
                'kebab-case-key' => 'kebab_val',
            ],
        ];

        $this->expectException(PropertyBindingException::class);
        $this->hydrator->hydrate(DummyStrictCaseProperties::class, $config);
    }

    public function testHydrateNestedProperties(): void
    {
        $config = [
            'parent' => [
                'parent_title' => 'Main Section',
                'child' => [
                    'child_name' => 'Custom Child',
                ],
            ],
        ];

        /** @var DummyParentProperties $props */
        $props = $this->hydrator->hydrate(DummyParentProperties::class, $config);

        self::assertSame('Main Section', $props->getParentTitle());
        self::assertSame('Custom Child', $props->getChild()->getChildName());
    }

    public function testHydrateNoPrefixProperties(): void
    {
        $config = [
            'root-key' => 'root_value',
            'root_snake_key' => 'snake_value',
        ];

        /** @var DummyNoPrefixProperties $props */
        $props = $this->hydrator->hydrate(DummyNoPrefixProperties::class, $config);

        self::assertSame('root_value', $props->getRootKey());
        self::assertSame('snake_value', $props->getRootSnakeKey());
    }

    public function testHydrateScopeFallbackWhenPrefixNotFoundInConfig(): void
    {
        /** @var DummyScopeFallbackProperties $props */
        $props = $this->hydrator->hydrate(DummyScopeFallbackProperties::class, [
            'direct_key' => 'resolved_from_root',
        ]);
        self::assertSame('resolved_from_root', $props->getDirectKey());
    }

    public function testHydrateWorksForUnannotatedClass(): void
    {
        /** @var DummyUnannotatedClass $props */
        $props = $this->hydrator->hydrate(DummyUnannotatedClass::class, [
            'foo' => 'custom_foo',
        ]);
        self::assertSame('custom_foo', $props->getFoo());
    }

    public function testHydrateClassWithoutConstructor(): void
    {
        $props = $this->hydrator->hydrate(DummyNoConstructor::class, []);
        // @phpstan-ignore staticMethod.alreadyNarrowedType (Testing contract assertion)
        self::assertInstanceOf(DummyNoConstructor::class, $props);
    }

    #[DataProvider('invalidClassesProvider')]
    public function testHydrateInvalidClassesThrowException(string $className, string $expectedMessage): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->expectExceptionMessageIs($expectedMessage);

        // @phpstan-ignore argument.type (Testing invalid class-string resolution)
        $this->hydrator->hydrate($className, []);
    }

    /**
     * @return array<string, array{class-string|string, string}>
     */
    public static function invalidClassesProvider(): iterable
    {
        return [
            'non-existent class' => [
                'NonExistentClassNamespace\FakeClass',
                "Cannot hydrate non-existent class 'NonExistentClassNamespace\\FakeClass'.",
            ],
            'abstract class' => [
                DummyAbstractClass::class,
                "Cannot hydrate abstract class, interface, trait, or enum '" . DummyAbstractClass::class . "'.",
            ],
            'interface' => [
                DummyInterface::class,
                "Cannot hydrate abstract class, interface, trait, or enum '" . DummyInterface::class . "'.",
            ],
            'trait' => [
                DummyTrait::class,
                "Cannot hydrate abstract class, interface, trait, or enum '" . DummyTrait::class . "'.",
            ],
            'enum' => [
                EnvironmentEnum::class,
                "Cannot hydrate abstract class, interface, trait, or enum '" . EnvironmentEnum::class . "'.",
            ],
        ];
    }

    /**
     * @param class-string<object> $className
     * @param array<string, mixed> $config
     */
    #[DataProvider('nullableAndDefaultValuesProvider')]
    public function testHydrateNullableAndDefaultParameters(string $className, array $config, ?string $expected): void
    {
        $props = $this->hydrator->hydrate($className, $config);
        if ($props instanceof DummyNullableNoDefault) {
            self::assertSame($expected, $props->getNullableNoDefault());
        } elseif ($props instanceof DummyExplicitNullWithDefault) {
            self::assertSame($expected, $props->getDefaultField());
        } elseif ($props instanceof DummyUntypedNoDefault) {
            self::assertSame($expected, $props->getUntypedNoDefault());
        }
    }

    /**
     * @return array<string, array{class-string, array<string, mixed>, ?string}>
     */
    public static function nullableAndDefaultValuesProvider(): iterable
    {
        return [
            'missing nullable without default returns null' => [
                DummyNullableNoDefault::class,
                [],
                null,
            ],
            'explicit null for nullable without default returns null' => [
                DummyNullableNoDefault::class,
                ['nullable_no_default' => null],
                null,
            ],
            'explicit null for param with default returns default value' => [
                DummyExplicitNullWithDefault::class,
                ['default_field' => null],
                'fallback_value',
            ],
            'missing untyped param without default returns null' => [
                DummyUntypedNoDefault::class,
                [],
                null,
            ],
        ];
    }

    public function testHydrateThrowsExceptionOnMissingRequiredParameter(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->expectExceptionMessageIs("Missing required configuration value for property 'requiredParam' in class '" . DummyMissingRequiredProperties::class . "' (expected at path 'required_param').");
        $this->hydrator->hydrate(DummyMissingRequiredProperties::class, ['missing' => []]);
    }

    public function testHydrateExplicitNullForRequiredNonNullableParameterThrowsException(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->expectExceptionMessageIs("Configuration value for property 'requiredField' in class '" . DummyExplicitNullRequired::class . "' (path 'required_field') is null, but the parameter is not nullable.");
        $this->hydrator->hydrate(DummyExplicitNullRequired::class, [
            'required_field' => null,
        ]);
    }

    public function testHydrateWithCustomInjectedCollaboratorInterfaces(): void
    {
        $mockPathResolver = $this->createMock(ConfigPathResolverInterface::class);
        $mockValueCaster = $this->createMock(PropertyValueCasterInterface::class);

        $mockPathResolver
            ->expects(self::once())
            ->method('resolveClassScope')
            ->willReturn(['direct_key' => 'InjectedVal']);

        $mockPathResolver
            ->expects(self::once())
            ->method('getValueByPath')
            ->willReturnCallback(static function (array $data, string $path, bool &$found) {
                $found = true;

                return 'InjectedVal';
            });

        $mockValueCaster
            ->expects(self::once())
            ->method('castValue')
            ->willReturn('CustomInjected');

        $hydrator = new PropertyHydrator($mockPathResolver, $mockValueCaster);

        /** @var DummyScopeFallbackProperties $props */
        $props = $hydrator->hydrate(DummyScopeFallbackProperties::class, ['scope_fallback' => []]);

        self::assertSame('CustomInjected', $props->getDirectKey());
    }
}
