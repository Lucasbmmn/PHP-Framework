<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Attribute;

use Lucasbmmn\Framework\Validation\Attribute\Min;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MinTest extends TestCase
{
    #[DataProvider('validValuesProvider')]
    public function testMinWithValidValues(Min $constraint, mixed $value): void
    {
        self::assertNull($constraint->validate($value, 'property'));
    }

    public static function validValuesProvider(): iterable
    {
        return [
            'null ignored' => [new Min(10), null],
            'empty string ignored' => [new Min(10), ''],
            'exact minimum int' => [new Min(10), 10],
            'above minimum int' => [new Min(10), 15],
            'exact minimum float' => [new Min(10.5), 10.5],
            'above minimum float' => [new Min(10.5), 10.6],
            'numeric string' => [new Min(10), '20'],
            'negative minimum' => [new Min(-5), -3],
        ];
    }

    #[DataProvider('invalidValuesProvider')]
    public function testMinWithInvalidValues(Min $constraint, mixed $value, string $expectedMessage): void
    {
        self::assertSame($expectedMessage, $constraint->validate($value, 'property'));
    }

    public static function invalidValuesProvider(): iterable
    {
        return [
            'below minimum integer' => [new Min(10), 9, 'This value should be 10 or more.'],
            'below minimum float' => [new Min(10.5), 10.4, 'This value should be 10.5 or more.'],
            'below minimum string' => [new Min(10), '9.9', 'This value should be 10 or more.'],
            'non-numeric string' => [new Min(10), 'not_a_number', 'This value must be a number.'],
            'non-numeric array' => [new Min(10), [1], 'This value must be a number.'],
            'custom error message' => [new Min(18, message: 'Must be 18+.'), 17, 'Must be 18+.'],
            'custom message with placeholders' => [
                new Min(18, message: '{property} must be at least {min} (limit: {limit}, value: {value}).'),
                16,
                'property must be at least 18 (limit: 18, value: 18).',
            ],
        ];
    }
}
