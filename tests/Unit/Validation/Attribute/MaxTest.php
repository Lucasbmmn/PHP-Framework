<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Attribute;

use Lucasbmmn\Framework\Validation\Attribute\Max;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MaxTest extends TestCase
{
    #[DataProvider('validValuesProvider')]
    public function testMaxWithValidValues(Max $constraint, mixed $value): void
    {
        self::assertNull($constraint->validate($value, 'property'));
    }

    public static function validValuesProvider(): iterable
    {
        return [
            'null ignored' => [new Max(100), null],
            'empty string ignored' => [new Max(100), ''],
            'exact maximum int' => [new Max(100), 100],
            'below maximum int' => [new Max(100), 50],
            'exact maximum float' => [new Max(99.5), 99.5],
            'below maximum float' => [new Max(99.5), 99.4],
            'numeric string' => [new Max(100), '50'],
            'zero value' => [new Max(100), 0],
            'negative maximum' => [new Max(-5), -10],
        ];
    }

    #[DataProvider('invalidValuesProvider')]
    public function testMaxWithInvalidValues(Max $constraint, mixed $value, string $expectedMessage): void
    {
        self::assertSame($expectedMessage, $constraint->validate($value, 'property'));
    }

    public static function invalidValuesProvider(): iterable
    {
        return [
            'above maximum integer' => [new Max(100), 101, 'This value should be 100 or less.'],
            'above maximum float' => [new Max(99.5), 99.6, 'This value should be 99.5 or less.'],
            'above maximum string' => [new Max(100), '100.1', 'This value should be 100 or less.'],
            'non-numeric string' => [new Max(100), 'abc', 'This value must be a number.'],
            'non-numeric array' => [new Max(100), [200], 'This value must be a number.'],
            'custom error message' => [new Max(50, message: 'Max allowed is 50.'), 60, 'Max allowed is 50.'],
            'custom message with placeholders' => [
                new Max(50, message: '{property} must be at most {max} (limit: {limit}, value: {value}).'),
                55,
                'property must be at most 50 (limit: 50, value: 50).',
            ],
        ];
    }
}
