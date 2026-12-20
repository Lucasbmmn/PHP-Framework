<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Password;

use Lucasbmmn\Framework\Security\Password\Exception\InvalidPasswordException;
use Lucasbmmn\Framework\Security\Password\Exception\PasswordHashingException;

/**
 * Contract for secure password hashing, verification, and rehashing algorithms.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc9106 RFC 9106: Argon2 Memory-Hard Function for Password Hashing.
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html OWASP: Password Storage Cheat Sheet.
 */
interface PasswordHasherInterface
{
    /**
     * Hashes a plain-text password using the configured hashing algorithm.
     *
     * @param string $plainPassword The plain text password to hash.
     *
     * @return string The hashed password string.
     *
     * @throws PasswordHashingException If hashing fails or the algorithm is unsupported.
     */
    public function hash(string $plainPassword): string;

    /**
     * Verifies that a plain-text password matches a hashed password.
     *
     * @param string $plainPassword  The plain text password to verify.
     * @param string $hashedPassword The hashed password to compare against.
     *
     * @return bool Returns true when the password matches the hash.
     *
     * @throws InvalidPasswordException If the password does not match or is invalid.
     */
    public function verify(string $plainPassword, string $hashedPassword): bool;

    /**
     * Checks if the given hash needs to be rehashed based on current algorithm or cost parameters.
     *
     * @param string $hashedPassword The hashed password to inspect.
     *
     * @return bool True if rehashing is needed, false otherwise.
     */
    public function needsRehash(string $hashedPassword): bool;
}
