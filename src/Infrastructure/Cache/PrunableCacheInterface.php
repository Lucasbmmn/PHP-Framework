<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Cache;

use Psr\SimpleCache\CacheInterface;

/**
 * Contract for cache backends capable of pruning expired entries.
 *
 * Extends PSR-16 CacheInterface so that any prunable cache
 * provides both standard cache operations and maintenance pruning.
 */
interface PrunableCacheInterface extends CacheInterface
{
    /**
     * Remove expired cache items from the storage backend.
     *
     * @return bool True on success, false otherwise.
     */
    public function prune(): bool;
}
