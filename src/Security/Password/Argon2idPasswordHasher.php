<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Password;

use Lucasbmmn\Framework\Security\Password\Exception\InvalidPasswordException;
use Lucasbmmn\Framework\Security\Password\Exception\PasswordHashingException;
use Lucasbmmn\Framework\Security\Password\Property\Argon2idProperties;
use Override;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Password hasher implementation utilizing the Argon2id hashing algorithm.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc9106 RFC 9106: Argon2 Memory-Hard Function for Password Hashing.
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html OWASP: Password Storage Cheat Sheet.
 */
final readonly class Argon2idPasswordHasher implements PasswordHasherInterface
{
    /**
     * @param Argon2idProperties $properties Hashing cost and parallelism configuration properties.
     * @param LoggerInterface    $logger     PSR-3 logger instance.
     */
    public function __construct(
        private Argon2idProperties $properties,
        private LoggerInterface $logger,
    ) {}

    #[Override]
    public function hash(string $plainPassword): string
    {
        try {
            return password_hash($plainPassword, PASSWORD_ARGON2ID, [
                'memory_cost' => $this->properties->getMemoryCost(),
                'time_cost' => $this->properties->getTimeCost(),
                'threads' => $this->properties->getThreads(),
            ]);
        } catch (Throwable $e) {
            $this->logger->error('Password hashing failed due to system error', [
                'exception' => $e,
            ]);

            throw new PasswordHashingException("Failed to hash password: {$e->getMessage()}", $e->getCode(), $e);
        }
    }

    #[Override]
    public function verify(string $plainPassword, string $hashedPassword): bool
    {
        if ($plainPassword === '' || $hashedPassword === '' || !password_verify($plainPassword, $hashedPassword)) {
            throw new InvalidPasswordException('Invalid password.');
        }

        return true;
    }

    #[Override]
    public function needsRehash(string $hashedPassword): bool
    {
        if ($hashedPassword === '') {
            return false;
        }

        return password_needs_rehash($hashedPassword, PASSWORD_ARGON2ID, [
            'memory_cost' => $this->properties->getMemoryCost(),
            'time_cost' => $this->properties->getTimeCost(),
            'threads' => $this->properties->getThreads(),
        ]);
    }
}
