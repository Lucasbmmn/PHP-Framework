<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Password\Exception;

use Throwable;

/**
 * Exception thrown when a plain-text password does not match the stored hash.
 */
class InvalidPasswordException extends PasswordHashingException
{
    /**
     * @param string         $message  Error message.
     * @param int            $code     Error code.
     * @param Throwable|null $previous Previous exception in stack.
     */
    public function __construct(string $message = 'Invalid password.', int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
