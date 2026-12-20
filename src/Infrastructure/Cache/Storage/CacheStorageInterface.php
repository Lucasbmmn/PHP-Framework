<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Cache\Storage;

/**
 * Storage contract for low-level cache backends.
 */
interface CacheStorageInterface
{
    /**
     * Reads a cache entry by key.
     *
     * @param string $key Cache key.
     *
     * @return CacheEntry|null Entry with the cached value, or null if missing, expired, or invalid.
     */
    public function read(string $key): ?CacheEntry;

    /**
     * Checks if a valid, non-expired cache entry exists for the given key.
     *
     * @param string $key Cache key.
     *
     * @return bool True if valid entry exists.
     */
    public function has(string $key): bool;

    /**
     * Writes data to the cache storage.
     *
     * @param string $key       Cache key.
     * @param int    $expiresAt Expiration Unix timestamp (0 for indefinite).
     * @param mixed  $value     Data to serialize and cache.
     *
     * @return bool True if written successfully, false otherwise.
     */
    public function write(string $key, int $expiresAt, mixed $value): bool;

    /**
     * Deletes a cache entry by key.
     *
     * @param string $key Cache key.
     *
     * @return bool True on success or if file does not exist.
     */
    public function delete(string $key): bool;

    /**
     * Clears all cached items in this storage.
     *
     * @return bool True if all items were removed, false otherwise.
     */
    public function clear(): bool;

    /**
     * Removes expired cache items from storage.
     *
     * @return bool True on completion.
     */
    public function prune(): bool;
}
