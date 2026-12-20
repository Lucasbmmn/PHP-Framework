<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Cache\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for filesystem cache adapters.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc9111 RFC 9111: HTTP Caching.
 */
#[Property('cache.file')]
final readonly class FileCacheProperties
{
    /**
     * @param string $directory       Relative or absolute filesystem directory path for storing cache files.
     * @param int    $defaultLifetime Default cache TTL in seconds.
     * @param string $namespace       Namespace prefix for cache keys to isolate domains.
     */
    public function __construct(
        private string $directory = 'var/cache/app',
        private int $defaultLifetime = 3600,
        private string $namespace = '',
    ) {}

    public function getDirectory(): string
    {
        return $this->directory;
    }

    public function getDefaultLifetime(): int
    {
        return $this->defaultLifetime;
    }

    public function getNamespace(): string
    {
        return $this->namespace;
    }
}
