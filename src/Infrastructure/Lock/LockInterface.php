<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Lock;

use Lucasbmmn\Framework\Infrastructure\Lock\Exception\LockAcquisitionException;
use Lucasbmmn\Framework\Infrastructure\Lock\Exception\LockException;

/**
 * Contract for cross-process resource synchronization and mutual exclusion locks.
 */
interface LockInterface
{
    /**
     * Executes a callback exclusively under this lock, blocking until acquired
     * and guaranteeing release in a finally block.
     *
     * @template T
     *
     * @param callable(): T $callback Callback to execute exclusively under the lock.
     *
     * @return T The return value of the callback.
     *
     * @throws LockAcquisitionException If the lock cannot be acquired.
     * @throws LockException            If directory creation or file opening fails.
     */
    public function synchronize(callable $callback): mixed;

    /**
     * Blocks until the lock is acquired.
     *
     * @throws LockAcquisitionException If the lock cannot be acquired.
     * @throws LockException            If directory creation or file opening fails.
     */
    public function acquire(): void;

    /**
     * Releases the lock.
     */
    public function release(): void;

    /**
     * Checks if the lock is currently held by this instance.
     *
     * @return bool True if acquired, false otherwise.
     */
    public function isAcquired(): bool;

    /**
     * Returns the resource identifier.
     *
     * @return string Unique resource name.
     */
    public function getResource(): string;
}
