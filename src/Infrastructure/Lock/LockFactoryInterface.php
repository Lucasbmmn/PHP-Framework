<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Lock;

/**
 * Factory contract for instantiating named resource locks.
 */
interface LockFactoryInterface
{
    /**
     * Creates a LockInterface for the specified resource name.
     *
     * @param string    $resource    Unique identifier of the resource to protect.
     * @param bool|null $autoRelease Whether to automatically release the lock on destruction.
     *                               If null, falls back to factory default configuration.
     *
     * @return LockInterface The configured lock instance.
     */
    public function createLock(string $resource, ?bool $autoRelease = null): LockInterface;
}
