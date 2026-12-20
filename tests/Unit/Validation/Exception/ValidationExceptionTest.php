<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Exception;

use Lucasbmmn\Framework\Validation\Exception\ValidationException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ValidationExceptionTest extends TestCase
{
    public function testValidationExceptionDefaultsAndViolations(): void
    {
        $violations = [
            'name' => ['Name is required.', 'Name must be at least 3 characters.'],
            'email' => ['This value is not a valid email address.'],
        ];

        $exception = new ValidationException($violations);

        self::assertSame($violations, $exception->getViolations());
        self::assertSame('Validation failed', $exception->getMessage());
        self::assertNull($exception->getErrorCode());
    }

    public function testValidationExceptionWithCustomParameters(): void
    {
        $violations = ['field' => ['Error message']];
        $previous = new RuntimeException('Root cause');

        $exception = new ValidationException(
            violations: $violations,
            message: 'Custom validation message',
            errorCode: 'CUSTOM_ERROR_CODE',
            code: 100,
            previous: $previous,
        );

        self::assertSame($violations, $exception->getViolations());
        self::assertSame('Custom validation message', $exception->getMessage());
        self::assertSame('CUSTOM_ERROR_CODE', $exception->getErrorCode());
        self::assertSame(100, $exception->getCode());
        self::assertSame($previous, $exception->getPrevious());
    }
}
