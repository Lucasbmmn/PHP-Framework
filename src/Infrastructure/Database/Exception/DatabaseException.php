<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Database\Exception;

use Lucasbmmn\Framework\Exception\FrameworkExceptionInterface;
use Lucasbmmn\Framework\Exception\RuntimeException;

/**
 * Exception thrown when a database connection, query execution, or transaction operation fails.
 */
class DatabaseException extends RuntimeException implements FrameworkExceptionInterface {}
