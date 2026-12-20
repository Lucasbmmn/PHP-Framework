<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Attribute;

use Lucasbmmn\Framework\Validation\Attribute\NotNull;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NotNullTest extends TestCase
{
    #[DataProvider('validValuesProvider')]
    public function testNotNullWithValidValues(mixed $value): void
    {
        $constraint = new NotNull();
        self::assertNull($constraint->validate($value, 'property'));
    }

    public static function validValuesProvider(): iterable
    {
        return [
            'empty string' => [''],
            'string' => ['valid'],
            'zero integer' => [0],
            'integer' => [42],
            'boolean false' => [false],
            'boolean true' => [true],
            'empty array' => [[]],
            'array' => [['item']],
        ];
    }

    #[DataProvider('invalidValuesProvider')]
    public function testNotNullWithInvalidValues(?string $customMessage, string $expectedMessage): void
    {
        $constraint = $customMessage !== null ? new NotNull(message: $customMessage) : new NotNull();
        self::assertSame($expectedMessage, $constraint->validate(null, 'property'));
    }

    public static function invalidValuesProvider(): iterable
    {
        return [
            'null with default message' => [null, 'This value should not be null.'],
            'null with custom message' => ['Field cannot be null.', 'Field cannot be null.'],
            'null with property placeholder' => ['The property {property} is required and cannot be null.', 'The property property is required and cannot be null.'],
        ];
    }
}
