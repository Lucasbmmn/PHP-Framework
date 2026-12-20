<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Attribute;

use Lucasbmmn\Framework\Validation\Attribute\Email;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    #[DataProvider('validValuesProvider')]
    public function testEmailWithValidValues(mixed $value): void
    {
        $constraint = new Email();
        self::assertNull($constraint->validate($value, 'property'));
    }

    public static function validValuesProvider(): iterable
    {
        return [
            'null ignored' => [null],
            'empty string ignored' => [''],
            'standard email' => ['user@example.com'],
            'email with subdomains' => ['user@mail.sub.example.com'],
            'email with plus tag' => ['user+tag@domain.co.uk'],
            'email with dots and hyphens' => ['john.doe-123@domain-test.fr'],
        ];
    }

    #[DataProvider('invalidValuesProvider')]
    public function testEmailWithInvalidValues(mixed $value, ?string $customMessage, string $expectedMessage): void
    {
        $constraint = $customMessage !== null ? new Email(message: $customMessage) : new Email();
        self::assertSame($expectedMessage, $constraint->validate($value, 'property'));
    }

    public static function invalidValuesProvider(): iterable
    {
        $defaultMsg = 'This value is not a valid email address.';

        return [
            'plain string' => ['not-an-email', null, $defaultMsg],
            'missing top level' => ['user@localhost', null, $defaultMsg],
            'missing username' => ['@example.com', null, $defaultMsg],
            'missing domain' => ['user@', null, $defaultMsg],
            'spaces in email' => ['user @example.com', null, $defaultMsg],
            'integer input' => [12345, null, $defaultMsg],
            'array input' => [['user@example.com'], null, $defaultMsg],
            'custom error message' => ['invalid', 'Please enter a valid email.', 'Please enter a valid email.'],
            'custom message with placeholders' => ['invalid@domain', 'Field {property} received invalid email "{value}".', 'Field property received invalid email "invalid@domain".'],
        ];
    }
}
