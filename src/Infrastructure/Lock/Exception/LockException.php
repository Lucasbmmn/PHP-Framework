<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Lock\Exception;

use Lucasbmmn\Framework\Exception\FrameworkExceptionInterface;
use Lucasbmmn\Framework\Exception\RuntimeException;

/**
 * Base exception thrown when a lock management or file operation fails.
 */
class LockException extends RuntimeException implements FrameworkExceptionInterface {}
