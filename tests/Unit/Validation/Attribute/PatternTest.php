<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Attribute;

use Lucasbmmn\Framework\Validation\Attribute\Pattern;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PatternTest extends TestCase
{
    #[DataProvider('validValuesProvider')]
    public function testPatternWithValidValues(Pattern $constraint, mixed $value): void
    {
        self::assertNull($constraint->validate($value, 'property'));
    }

    public static function validValuesProvider(): iterable
    {
        return [
            'null ignored' => [new Pattern('/^[A-Z]{3}$/'), null],
            'empty string ignored' => [new Pattern('/^[A-Z]{3}$/'), ''],
            'uppercase 3 letters' => [new Pattern('/^[A-Z]{3}$/'), 'ABC'],
            'code with digits' => [new Pattern('/^[A-Z]{3}-\d{3}$/'), 'XYZ-999'],
            'phone format' => [new Pattern('/^\+33\d{9}$/'), '+33612345678'],
        ];
    }

    #[DataProvider('invalidValuesProvider')]
    public function testPatternWithInvalidValues(Pattern $constraint, mixed $value, string $expectedMessage): void
    {
        self::assertSame($expectedMessage, $constraint->validate($value, 'property'));
    }

    public static function invalidValuesProvider(): iterable
    {
        return [
            'lowercase instead of uppercase' => [
                new Pattern('/^[A-Z]{3}$/'),
                'abc',
                'This value is invalid.',
            ],
            'too long pattern' => [
                new Pattern('/^[A-Z]{3}$/'),
                'ABCD',
                'This value is invalid.',
            ],
            'non-string integer value' => [
                new Pattern('/^\d+$/'),
                12345,
                'This value must be a string.',
            ],
            'non-string array value' => [
                new Pattern('/^\d+$/'),
                ['123'],
                'This value must be a string.',
            ],
            'custom error message' => [
                new Pattern('/^[0-9]+$/', message: 'Digits only.'),
                'letters',
                'Digits only.',
            ],
            'custom message with placeholders' => [
                new Pattern('/^[0-9]+$/', message: '{property} "{value}" must match regex {pattern}.'),
                'letters',
                'property "letters" must match regex /^[0-9]+$/.',
            ],
        ];
    }
}
