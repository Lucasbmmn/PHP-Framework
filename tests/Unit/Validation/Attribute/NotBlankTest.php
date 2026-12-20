<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Attribute;

use Lucasbmmn\Framework\Validation\Attribute\NotBlank;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NotBlankTest extends TestCase
{
    #[DataProvider('validValuesProvider')]
    public function testNotBlankWithValidValues(mixed $value): void
    {
        $constraint = new NotBlank();
        self::assertNull($constraint->validate($value, 'property'));
    }

    public static function validValuesProvider(): iterable
    {
        return [
            'non-empty string' => ['hello'],
            'string with whitespace' => ['  hello  '],
            'integer' => [123],
            'zero integer' => [0],
            'boolean false' => [false],
            'boolean true' => [true],
            'non-empty array' => [['item']],
        ];
    }

    #[DataProvider('invalidValuesProvider')]
    public function testNotBlankWithInvalidValues(mixed $value, ?string $customMessage, string $expectedMessage): void
    {
        $constraint = $customMessage !== null ? new NotBlank(message: $customMessage) : new NotBlank();
        self::assertSame($expectedMessage, $constraint->validate($value, 'property'));
    }

    public static function invalidValuesProvider(): iterable
    {
        return [
            'null with default message' => [null, null, 'This value should not be blank.'],
            'empty string with default message' => ['', null, 'This value should not be blank.'],
            'whitespace only with default message' => ['   ', null, 'This value should not be blank.'],
            'empty array with default message' => [[], null, 'This value should not be blank.'],
            'null with custom message' => [null, 'Custom error', 'Custom error'],
            'empty string with custom message' => ['', 'Custom error', 'Custom error'],
            'whitespace only with custom message' => ['   ', 'Custom error', 'Custom error'],
            'empty array with custom message' => [[], 'Custom error', 'Custom error'],
            'custom message with property placeholder' => ['', 'The {property} cannot be blank.', 'The property cannot be blank.'],
        ];
    }
}
