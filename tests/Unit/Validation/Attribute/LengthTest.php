<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Attribute;

use ArrayObject;
use Lucasbmmn\Framework\Validation\Attribute\Length;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class LengthTest extends TestCase
{
    #[DataProvider('validValuesProvider')]
    public function testLengthWithValidValues(Length $constraint, mixed $value): void
    {
        self::assertNull($constraint->validate($value, 'property'));
    }

    public static function validValuesProvider(): iterable
    {
        return [
            'null ignored' => [new Length(min: 3, max: 5), null],
            'empty string ignored' => [new Length(min: 3, max: 5), ''],
            'string exact min' => [new Length(min: 3, max: 5), 'abc'],
            'string inside range' => [new Length(min: 3, max: 5), 'abcd'],
            'string exact max' => [new Length(min: 3, max: 5), 'abcde'],
            'multibyte UTF-8 string within' => [new Length(min: 2, max: 4), 'café'],
            'multibyte UTF-8 string min' => [new Length(min: 2, max: 4), 'hé'],
            'array exact min' => [new Length(min: 2, max: 3), ['a', 'b']],
            'array exact max' => [new Length(min: 2, max: 3), ['a', 'b', 'c']],
            'Countable object inside range' => [new Length(min: 1, max: 3), new ArrayObject(['x', 'y'])],
            'min only constraint valid' => [new Length(min: 3), 'abcdef'],
            'max only constraint valid' => [new Length(max: 5), 'abc'],
        ];
    }

    #[DataProvider('invalidValuesProvider')]
    public function testLengthWithInvalidValues(Length $constraint, mixed $value, string $expectedMessage): void
    {
        self::assertSame($expectedMessage, $constraint->validate($value, 'property'));
    }

    public static function invalidValuesProvider(): iterable
    {
        return [
            'string too short' => [
                new Length(min: 3),
                'ab',
                'This value should have 3 characters or more.',
            ],
            'string too long' => [
                new Length(max: 5),
                'abcdef',
                'This value should have 5 characters or less.',
            ],
            'multibyte UTF-8 string too short' => [
                new Length(min: 2),
                'h',
                'This value should have 2 characters or more.',
            ],
            'array too short' => [
                new Length(min: 2),
                ['a'],
                'This value should have 2 items or more.',
            ],
            'array too long' => [
                new Length(max: 2),
                ['a', 'b', 'c'],
                'This value should have 2 items or less.',
            ],
            'unsupported integer type' => [
                new Length(min: 1, max: 10),
                12345,
                'This value must be a string, array, or Countable object.',
            ],
            'unsupported object type' => [
                new Length(min: 1, max: 10),
                new stdClass(),
                'This value must be a string, array, or Countable object.',
            ],
            'custom error message' => [
                new Length(min: 5, message: 'Custom length error.'),
                'abc',
                'Custom length error.',
            ],
            'custom message with placeholders for min' => [
                new Length(min: 5, message: 'Property {property} must have at least {min} {unit} (current: {length}, limit: {limit}).'),
                'abc',
                'Property property must have at least 5 characters (current: 3, limit: 5).',
            ],
            'custom message with placeholders for max' => [
                new Length(max: 3, message: 'Field {property} exceeded max of {max} {unit} (current: {length}, limit: {limit}).'),
                'abcd',
                'Field property exceeded max of 3 characters (current: 4, limit: 3).',
            ],
            'custom message with both min and max' => [
                new Length(min: 5, max: 10, message: '{property} length {length} is not between {min} and {max} {unit}.'),
                'hi',
                'property length 2 is not between 5 and 10 characters.',
            ],
        ];
    }
}
