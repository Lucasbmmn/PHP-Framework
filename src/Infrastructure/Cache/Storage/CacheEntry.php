<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Cache\Storage;

/**
 * Value object representing a retrieved cache entry.
 */
final readonly class CacheEntry
{
    /**
     * @param mixed $value The unserialized cached payload.
     */
    public function __construct(
        public mixed $value,
    ) {}
}
