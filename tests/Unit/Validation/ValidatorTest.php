<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use Lucasbmmn\Framework\Validation\Attribute\Email;
use Lucasbmmn\Framework\Validation\Attribute\Length;
use Lucasbmmn\Framework\Validation\Attribute\Max;
use Lucasbmmn\Framework\Validation\Attribute\Min;
use Lucasbmmn\Framework\Validation\Attribute\NotBlank;
use Lucasbmmn\Framework\Validation\Attribute\NotNull;
use Lucasbmmn\Framework\Validation\Attribute\Pattern;
use Lucasbmmn\Framework\Validation\Exception\ValidationException;
use Lucasbmmn\Framework\Validation\Validator;
use Override;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    private Validator $validator;

    #[Override]
    protected function setUp(): void
    {
        $this->validator = new Validator();
    }

    public function testValidDtoHasNoViolations(): void
    {
        $dto = new class(name: 'John Doe', email: 'john@example.com', requiredField: 'present', age: 25, code: 'ABC-123') {
            public function __construct(
                #[NotBlank]
                #[Length(min: 3, max: 20)]
                public string $name,
                #[Email]
                public string $email,
                #[NotNull]
                public ?string $requiredField = null,
                #[Min(10)]
                #[Max(100)]
                public ?int $age = null,
                #[Pattern('/^[A-Z]{3}-\d{3}$/')]
                public ?string $code = null,
            ) {}
        };

        $violations = $this->validator->validate($dto);

        self::assertSame([], $violations);
    }

    public function testInvalidDtoCollectsViolations(): void
    {
        $dto = new class(name: '', email: 'invalid-email', requiredField: null, age: 5, code: 'invalid-code') {
            public function __construct(
                #[NotBlank(message: 'Name is required.')]
                public string $name,
                #[Email]
                public string $email,
                #[NotNull]
                public ?string $requiredField,
                #[Min(10)]
                public ?int $age,
                #[Pattern('/^[A-Z]{3}-\d{3}$/')]
                public ?string $code,
            ) {}
        };

        $violations = $this->validator->validate($dto);

        self::assertArrayHasKey('name', $violations);
        self::assertSame(['Name is required.'], $violations['name']);

        self::assertArrayHasKey('email', $violations);
        self::assertArrayHasKey('requiredField', $violations);
        self::assertArrayHasKey('age', $violations);
        self::assertArrayHasKey('code', $violations);
    }

    public function testValidateOrThrowThrowsValidationExceptionOnFailure(): void
    {
        $dto = new class(name: '') {
            public function __construct(
                #[NotBlank]
                public string $name,
            ) {}
        };

        $this->expectException(ValidationException::class);
        $this->validator->validateOrThrow($dto);
    }

    public function testValidateOrThrowDoesNotThrowOnSuccess(): void
    {
        $dto = new class(name: 'Valid Name') {
            public function __construct(
                #[NotBlank]
                public string $name,
            ) {}
        };

        $this->expectNotToPerformAssertions();
        $this->validator->validateOrThrow($dto);
    }

    public function testUninitializedPropertyTreatedAsNull(): void
    {
        $dto = new class {
            #[NotBlank]
            // @phpstan-ignore property.uninitialized (Testing uninitialized property validation)
            public string $uninitialized;
        };

        $violations = $this->validator->validate($dto);

        self::assertArrayHasKey('uninitialized', $violations);
        self::assertSame('This value should not be blank.', $violations['uninitialized'][0]);
    }

    public function testMultipleConstraintsOnSamePropertyCollectAllViolations(): void
    {
        $dto = new class(text: '') {
            public function __construct(
                #[NotBlank(message: 'Cannot be blank.')]
                #[Length(min: 5, message: 'Must be at least 5 chars.')]
                public string $text,
            ) {}
        };

        $violations = $this->validator->validate($dto);

        self::assertArrayHasKey('text', $violations);
        self::assertContains('Cannot be blank.', $violations['text']);
    }

    public function testDtoWithoutConstraintsReturnsEmptyViolations(): void
    {
        $dto = new class {
            public string $arbitrary = 'value';
            public int $number = 42;
        };

        $violations = $this->validator->validate($dto);

        self::assertSame([], $violations);
    }
}
