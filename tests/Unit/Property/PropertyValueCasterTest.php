<?php

declare(strict_types=1);

namespace Tests\Unit\Property;

use ArrayIterator;
use Countable;
use Iterator;
use Lucasbmmn\Framework\Infrastructure\Config\Enum\EnvironmentEnum;
use Lucasbmmn\Framework\Property\Exception\PropertyBindingException;
use Lucasbmmn\Framework\Property\PropertyHydratorInterface;
use Lucasbmmn\Framework\Property\PropertyValueCaster;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use ReflectionException;
use ReflectionMethod;
use ReflectionType;

enum DummyUnitEnum
{
    case Draft;
    case Published;
}

enum DummyStandardBackedEnumFixture: int
{
    case Active = 1;
    case Inactive = 0;
}

final class DummyFromStringClass
{
    private string $value;

    private function __construct(string $value)
    {
        $this->value = $value;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }
}

final class DummyFromNameClass
{
    private string $name;

    private function __construct(string $name)
    {
        $this->name = $name;
    }

    public static function fromName(string $name): self
    {
        return new self($name);
    }

    public function getName(): string
    {
        return $this->name;
    }
}

final readonly class DummyNestedClass
{
    public function __construct(
        private string $foo = 'bar',
    ) {}

    public function getFoo(): string
    {
        return $this->foo;
    }
}

final readonly class DummySecondNestedClass
{
    public function __construct(
        private string $bar = 'baz',
    ) {}

    public function getBar(): string
    {
        return $this->bar;
    }
}

final class TypeCasterFixtures
{
    public function stringType(string $val): void {}

    public function intType(int $val): void {}

    public function floatType(float $val): void {}

    public function boolType(bool $val): void {}

    /**
     * @param list<mixed> $val
     */
    public function arrayType(array $val): void {}

    public function objectType(object $val): void {}

    /**
     * @param mixed $val
     */
    public function untyped($val): void {}

    public function backedEnumType(EnvironmentEnum $val): void {}

    public function standardBackedEnumType(DummyStandardBackedEnumFixture $val): void {}

    public function unitEnumType(DummyUnitEnum $val): void {}

    public function staticFromStringType(DummyFromStringClass $val): void {}

    public function staticFromNameType(DummyFromNameClass $val): void {}

    public function nestedClassType(DummyNestedClass $val): void {}

    public function unionType(DummyNestedClass|string $val): void {}

    public function unionFailingType(DummyNestedClass|DummySecondNestedClass $val): void {}

    /**
     * @param Countable&Iterator<mixed, mixed> $val
     */
    public function intersectionType(Countable&Iterator $val): void {}

    public function interfaceType(LoggerInterface $val): void {}
}

final class PropertyValueCasterTest extends TestCase
{
    private PropertyValueCaster $caster;
    private PropertyHydratorInterface $stubHydrator;

    #[Override]
    protected function setUp(): void
    {
        $this->caster = new PropertyValueCaster();
        $this->stubHydrator = self::createStub(PropertyHydratorInterface::class);
    }

    public function testCastValueReturnsRawValueWhenTypeIsNull(): void
    {
        $result = $this->caster->castValue('raw_data', null, [], $this->stubHydrator);
        self::assertSame('raw_data', $result);
    }

    public function testCastBuiltinTypes(): void
    {
        // String
        self::assertSame('123', $this->caster->castValue(123, $this->getType('stringType'), [], $this->stubHydrator));

        // Int
        self::assertSame(42, $this->caster->castValue('42', $this->getType('intType'), [], $this->stubHydrator));

        // Float
        self::assertSame(3.14, $this->caster->castValue('3.14', $this->getType('floatType'), [], $this->stubHydrator));

        // Bool
        self::assertTrue($this->caster->castValue(true, $this->getType('boolType'), [], $this->stubHydrator));
        self::assertTrue($this->caster->castValue('true', $this->getType('boolType'), [], $this->stubHydrator));
        self::assertTrue($this->caster->castValue('1', $this->getType('boolType'), [], $this->stubHydrator));
        self::assertFalse($this->caster->castValue('false', $this->getType('boolType'), [], $this->stubHydrator));

        // Array
        self::assertSame(['a' => 1], $this->caster->castValue(['a' => 1], $this->getType('arrayType'), [], $this->stubHydrator));

        // Object (default match)
        $obj = (object) ['key' => 'val'];
        self::assertSame($obj, $this->caster->castValue($obj, $this->getType('objectType'), [], $this->stubHydrator));
    }

    public function testCastInvalidBuiltinIntThrowsException(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->expectExceptionMessageIs('Cannot cast value of type "string" to int.');
        $this->caster->castValue('not_an_int', $this->getType('intType'), [], $this->stubHydrator);
    }

    public function testCastInvalidBuiltinFloatThrowsException(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->expectExceptionMessageIs('Cannot cast value of type "string" to float.');
        $this->caster->castValue('not_a_float', $this->getType('floatType'), [], $this->stubHydrator);
    }

    public function testCastInvalidBuiltinBoolThrowsException(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->expectExceptionMessageIs('Cannot cast value of type "string" to bool.');
        $this->caster->castValue('not_a_bool', $this->getType('boolType'), [], $this->stubHydrator);
    }

    public function testCastInvalidBuiltinStringThrowsException(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->expectExceptionMessageIs('Cannot cast value of type "array" to string.');
        $this->caster->castValue(['array'], $this->getType('stringType'), [], $this->stubHydrator);
    }

    public function testCastInvalidBuiltinArrayThrowsException(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->expectExceptionMessageIs('Cannot cast value of type "int" to array.');
        $this->caster->castValue(123, $this->getType('arrayType'), [], $this->stubHydrator);
    }

    public function testCastValueWhenAlreadyInstance(): void
    {
        $instance = new DummyNestedClass('custom');
        $result = $this->caster->castValue($instance, $this->getType('nestedClassType'), [], $this->stubHydrator);
        self::assertSame($instance, $result);
    }

    public function testCastStaticFromStringMethod(): void
    {
        $result = $this->caster->castValue('hello', $this->getType('staticFromStringType'), [], $this->stubHydrator);
        self::assertInstanceOf(DummyFromStringClass::class, $result);
        self::assertSame('hello', $result->getValue());
    }

    public function testCastStaticFromNameMethod(): void
    {
        $result = $this->caster->castValue('debug', $this->getType('staticFromNameType'), [], $this->stubHydrator);
        self::assertInstanceOf(DummyFromNameClass::class, $result);
        self::assertSame('DEBUG', $result->getName());
    }

    public function testCastBackedEnumValid(): void
    {
        $result = $this->caster->castValue('production', $this->getType('backedEnumType'), [], $this->stubHydrator);
        self::assertSame(EnvironmentEnum::PRODUCTION, $result);
    }

    public function testCastStandardBackedEnumValid(): void
    {
        $result = $this->caster->castValue(1, $this->getType('standardBackedEnumType'), [], $this->stubHydrator);
        self::assertSame(DummyStandardBackedEnumFixture::Active, $result);
    }

    public function testCastStandardBackedEnumInvalidThrowsException(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->caster->castValue(999, $this->getType('standardBackedEnumType'), [], $this->stubHydrator);
    }

    public function testCastUnitEnumValid(): void
    {
        $result = $this->caster->castValue('Published', $this->getType('unitEnumType'), [], $this->stubHydrator);
        self::assertSame(DummyUnitEnum::Published, $result);
    }

    public function testCastUnitEnumUnknownCaseThrowsBindingException(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->caster->castValue('NonExistent', $this->getType('unitEnumType'), [], $this->stubHydrator);
    }

    public function testCastNestedClassHydration(): void
    {
        $nestedInstance = new DummyNestedClass('hydrated');
        $hydrator = $this->createMock(PropertyHydratorInterface::class);
        $hydrator
            ->expects(self::once())
            ->method('hydrate')
            ->with(DummyNestedClass::class, ['foo' => 'hydrated'])
            ->willReturn($nestedInstance);

        $result = $this->caster->castValue(['foo' => 'hydrated'], $this->getType('nestedClassType'), [], $hydrator);
        self::assertSame($nestedInstance, $result);
    }

    public function testCastClassFromInvalidScalarThrowsBindingException(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->caster->castValue('not_an_array', $this->getType('nestedClassType'), [], $this->stubHydrator);
    }

    public function testCastUnionTypeMatchesFirstViableType(): void
    {
        // When array is passed, DummyNestedClass matches
        $nestedInstance = new DummyNestedClass('hydrated');
        $hydrator = $this->createMock(PropertyHydratorInterface::class);
        $hydrator
            ->expects(self::once())
            ->method('hydrate')
            ->with(DummyNestedClass::class, ['foo' => 'hydrated'])
            ->willReturn($nestedInstance);

        $result = $this->caster->castValue(['foo' => 'hydrated'], $this->getType('unionType'), [], $hydrator);
        self::assertSame($nestedInstance, $result);

        // When string is passed, DummyNestedClass throws PropertyBindingException and falls through to string
        $stringResult = $this->caster->castValue('fallback_string', $this->getType('unionType'), [], $this->stubHydrator);
        self::assertSame('fallback_string', $stringResult);
    }

    public function testCastUnionTypeWhenAllSubTypesThrowThrowsBindingException(): void
    {
        $this->expectException(PropertyBindingException::class);
        $this->expectExceptionMessageIs("Cannot cast value of type 'int' to union type '" . DummyNestedClass::class . '|' . DummySecondNestedClass::class . "'.");

        $raw = 12345;
        $this->caster->castValue($raw, $this->getType('unionFailingType'), [], $this->stubHydrator);
    }

    public function testCastIntersectionTypeReturnsRawValue(): void
    {
        $iterator = new ArrayIterator([1, 2]);
        $result = $this->caster->castValue($iterator, $this->getType('intersectionType'), [], $this->stubHydrator);
        self::assertSame($iterator, $result);
    }

    public function testCastInterfaceTypeReturnsRawValue(): void
    {
        $logger = new NullLogger();
        $result = $this->caster->castValue($logger, $this->getType('interfaceType'), [], $this->stubHydrator);
        self::assertSame($logger, $result);
    }

    /**
     * Extracts the reflection type of the first parameter of a fixture method.
     *
     * @param string $methodName Fixture method name on TypeCasterFixtures.
     *
     * @return ReflectionType|null Reflection type metadata.
     *
     * @throws ReflectionException When the reflection method does not exist.
     */
    private function getType(string $methodName): ?ReflectionType
    {
        $refMethod = new ReflectionMethod(TypeCasterFixtures::class, $methodName);

        return $refMethod->getParameters()[0]->getType();
    }
}
