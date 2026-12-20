<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Database;

use Lucasbmmn\Framework\Infrastructure\Database\Exception\DatabaseException;
use Throwable;

/**
 * Contract for executing database transactions safely with commit and rollback handling.
 */
interface TransactionManagerInterface
{
    /**
     * Executes a callback within a database transaction, automatically rolling back on error.
     *
     * @template T
     *
     * @param callable(DatabaseInterface): T $callback Closure to execute within the transaction.
     *
     * @return T The return value of the callback.
     *
     * @throws DatabaseException When beginning, committing, or rolling back the transaction fails.
     * @throws Throwable         When callback execution fails.
     */
    public function executeTransaction(callable $callback): mixed;
}
