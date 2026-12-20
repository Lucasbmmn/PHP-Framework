<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Password;

use Lucasbmmn\Framework\Security\Password\Argon2idPasswordHasher;
use Lucasbmmn\Framework\Security\Password\Exception\InvalidPasswordException;
use Lucasbmmn\Framework\Security\Password\Exception\PasswordHashingException;
use Lucasbmmn\Framework\Security\Password\Property\Argon2idProperties;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class Argon2idPasswordHasherTest extends TestCase
{
    public function testHashProducesValidArgon2idHash(): void
    {
        $hasher = $this->createFastHasher();

        $plainPassword = 'CorrectHorseBatteryStaple!123';
        $hash = $hasher->hash($plainPassword);

        self::assertNotSame('', $hash);
        self::assertStringStartsWith('$argon2id$', $hash);
        self::assertNotSame($plainPassword, $hash);
    }

    public function testHashWithInvalidCostThrowsPasswordHashingException(): void
    {
        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('error')
            ->with(
                'Password hashing failed due to system error',
                self::callback(static fn (array $ctx) => isset($ctx['exception'])),
            );

        // memoryCost = 0 triggers a ValueError from PHP's password_hash()
        $hasher = new Argon2idPasswordHasher(new Argon2idProperties(
            memoryCost: 0,
            timeCost: 2,
            threads: 1,
        ), $mockLogger);

        $this->expectException(PasswordHashingException::class);
        $this->expectExceptionMessageIs('Failed to hash password: Memory cost is outside of allowed memory range');

        $hasher->hash('SomeSecretPassword123');
    }

    public function testVerifyMatchingPasswordReturnsTrue(): void
    {
        $hasher = $this->createFastHasher();

        $plainPassword = 'MySecretPassword#2026';
        $hash = $hasher->hash($plainPassword);

        self::assertTrue($hasher->verify($plainPassword, $hash));
    }

    public function testVerifyMismatchingPasswordThrowsInvalidPasswordException(): void
    {
        $hasher = $this->createFastHasher();

        $hash = $hasher->hash('ValidPassword123');

        $this->expectException(InvalidPasswordException::class);
        $this->expectExceptionMessageIs('Invalid password.');

        $hasher->verify('WrongPassword123', $hash);
    }

    #[DataProvider('emptyOrInvalidInputProvider')]
    public function testVerifyEmptyOrInvalidInputsThrowInvalidPasswordException(string $plainPassword, string $hash): void
    {
        $hasher = $this->createFastHasher();

        $this->expectException(InvalidPasswordException::class);
        $this->expectExceptionMessageIs('Invalid password.');

        $hasher->verify($plainPassword, $hash);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function emptyOrInvalidInputProvider(): iterable
    {
        return [
            'empty plain password' => ['', '$argon2id$v=19$m=1024,t=2,p=1$dummy$dummy'],
            'empty hash' => ['ValidPassword123', ''],
            'both empty' => ['', ''],
            'invalid hash format' => ['ValidPassword123', 'not-a-valid-hash'],
        ];
    }

    public function testNeedsRehashReturnsFalseForEmptyHash(): void
    {
        $hasher = $this->createFastHasher();

        self::assertFalse($hasher->needsRehash(''));
    }

    public function testNeedsRehashReturnsFalseForMatchingParameters(): void
    {
        $hasher = $this->createFastHasher();

        $hash = $hasher->hash('PasswordToInspect');

        self::assertFalse($hasher->needsRehash($hash));
    }

    public function testNeedsRehashReturnsTrueForDifferentMemoryCost(): void
    {
        $initialHasher = $this->createFastHasher(memoryCost: 1024, timeCost: 2, threads: 1);
        $hash = $initialHasher->hash('PasswordToInspect');

        $upgradedHasher = $this->createFastHasher(memoryCost: 2048, timeCost: 2, threads: 1);

        self::assertTrue($upgradedHasher->needsRehash($hash));
    }

    public function testNeedsRehashReturnsTrueForDifferentTimeCost(): void
    {
        $initialHasher = $this->createFastHasher(memoryCost: 1024, timeCost: 2, threads: 1);
        $hash = $initialHasher->hash('PasswordToInspect');

        $upgradedHasher = $this->createFastHasher(memoryCost: 1024, timeCost: 3, threads: 1);

        self::assertTrue($upgradedHasher->needsRehash($hash));
    }

    public function testNeedsRehashReturnsTrueForDifferentAlgorithm(): void
    {
        $hasher = $this->createFastHasher();

        // Standard Bcrypt hash
        $bcryptHash = password_hash('PlainPassword123', PASSWORD_BCRYPT, ['cost' => 4]);

        self::assertTrue($hasher->needsRehash($bcryptHash));
    }

    public function testCustomPropertiesInjectedViaConstructor(): void
    {
        $props = new Argon2idProperties(
            memoryCost: 1024,
            timeCost: 2,
            threads: 1,
        );

        $hasher = new Argon2idPasswordHasher($props, new NullLogger());
        $hash = $hasher->hash('TestPassword');

        self::assertStringContainsString('m=1024,t=2,p=1', $hash);
        self::assertTrue($hasher->verify('TestPassword', $hash));
    }

    /**
     * Creates an Argon2idPasswordHasher configured with low cost parameters for rapid testing.
     *
     * @param int $memoryCost Memory cost in kibibytes.
     * @param int $timeCost   Number of iterations.
     * @param int $threads    Number of threads.
     *
     * @return Argon2idPasswordHasher Configured hasher instance.
     */
    private function createFastHasher(int $memoryCost = 1024, int $timeCost = 2, int $threads = 1): Argon2idPasswordHasher
    {
        return new Argon2idPasswordHasher(new Argon2idProperties(
            memoryCost: $memoryCost,
            timeCost: $timeCost,
            threads: $threads,
        ), new NullLogger());
    }
}
