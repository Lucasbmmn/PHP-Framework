<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Password\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for Argon2id password hashing parameters.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc9106 RFC 9106: Argon2 Memory-Hard Function for Password Hashing.
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html OWASP: Password Storage Cheat Sheet.
 */
#[Property('security.password.argon2id')]
final readonly class Argon2idProperties
{
    /**
     * @param int $memoryCost Memory cost in kibibytes.
     * @param int $timeCost   Time cost in number of iterations.
     * @param int $threads    Number of parallel hashing threads.
     */
    public function __construct(
        private int $memoryCost = PASSWORD_ARGON2_DEFAULT_MEMORY_COST,
        private int $timeCost = PASSWORD_ARGON2_DEFAULT_TIME_COST,
        private int $threads = PASSWORD_ARGON2_DEFAULT_THREADS,
    ) {}

    public function getMemoryCost(): int
    {
        return $this->memoryCost;
    }

    public function getTimeCost(): int
    {
        return $this->timeCost;
    }

    public function getThreads(): int
    {
        return $this->threads;
    }
}
