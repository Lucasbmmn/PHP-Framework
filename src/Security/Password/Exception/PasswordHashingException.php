<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Password\Exception;

use Lucasbmmn\Framework\Exception\FrameworkExceptionInterface;
use Lucasbmmn\Framework\Exception\RuntimeException;

/**
 * Exception thrown when password hashing or verification algorithms encounter an error.
 */
class PasswordHashingException extends RuntimeException implements FrameworkExceptionInterface {}
