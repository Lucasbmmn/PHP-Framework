<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Cache;

use DateInterval;
use Lucasbmmn\Framework\Infrastructure\Cache\Exception\InvalidCacheKeyException;
use Lucasbmmn\Framework\Infrastructure\Cache\Property\FileCacheProperties;
use Lucasbmmn\Framework\Infrastructure\Cache\Storage\CacheStorageInterface;
use Override;
use Psr\Clock\ClockInterface;

/**
 * Filesystem cache adapter implementing PSR-16 and prunable cache interfaces.
 *
 * Coordinates PSR-16 operations, TTL normalization, and delegates key validation
 * and file storage to injected collaborators via strict dependency injection.
 *
 * @see https://www.php-fig.org/psr/psr-16/ PSR-16: Common Interface for Caching Libraries.
 */
final readonly class FileCacheAdapter implements PrunableCacheInterface
{
    /**
     * @param FileCacheProperties        $properties Cache configuration properties.
     * @param CacheStorageInterface      $storage    Underlying storage engine.
     * @param CacheKeyValidatorInterface $validator  Cache key validator.
     * @param ClockInterface             $clock      PSR-20 clock instance.
     */
    public function __construct(
        private FileCacheProperties $properties,
        private CacheStorageInterface $storage,
        private CacheKeyValidatorInterface $validator,
        private ClockInterface $clock,
    ) {}

    #[Override]
    public function get(string $key, mixed $default = null): mixed
    {
        $validKey = $this->validator->validateKey($key);
        $entry = $this->storage->read($validKey);

        return $entry !== null ? $entry->value : $default;
    }

    #[Override]
    public function set(string $key, mixed $value, DateInterval|int|null $ttl = null): bool
    {
        $validKey = $this->validator->validateKey($key);
        $expiresAt = $this->calculateExpiresAt($ttl);

        if ($expiresAt === -1) {
            $this->storage->delete($validKey);

            return true;
        }

        return $this->storage->write($validKey, $expiresAt, $value);
    }

    #[Override]
    public function delete(string $key): bool
    {
        $validKey = $this->validator->validateKey($key);

        return $this->storage->delete($validKey);
    }

    #[Override]
    public function clear(): bool
    {
        return $this->storage->clear();
    }

    #[Override]
    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $results = [];
        foreach ($keys as $key) {
            // @phpstan-ignore function.alreadyNarrowedType (Defensive check for invalid keys at runtime required by PSR-16)
            if (!is_string($key)) {
                throw new InvalidCacheKeyException(sprintf('Cache key must be a string, %s given.', get_debug_type($key)));
            }
            $validKey = $this->validator->validateKey($key);
            $results[$validKey] = $this->get($validKey, $default);
        }

        return $results;
    }

    /**
     * @phpstan-ignore missingType.iterableValue (PSR-16 CacheInterface defines $values without generic iterable types)
     */
    #[Override]
    public function setMultiple(iterable $values, DateInterval|int|null $ttl = null): bool
    {
        $validated = [];
        foreach ($values as $key => $value) {
            if (!is_string($key)) {
                throw new InvalidCacheKeyException(sprintf('Cache key must be a string, %s given.', get_debug_type($key)));
            }
            $validKey = $this->validator->validateKey($key);
            $validated[$validKey] = $value;
        }

        $success = true;
        foreach ($validated as $key => $value) {
            if (!$this->set($key, $value, $ttl)) {
                $success = false;
            }
        }

        return $success;
    }

    #[Override]
    public function deleteMultiple(iterable $keys): bool
    {
        $validatedKeys = [];
        foreach ($keys as $key) {
            // @phpstan-ignore function.alreadyNarrowedType (Defensive check for invalid keys at runtime required by PSR-16)
            if (!is_string($key)) {
                throw new InvalidCacheKeyException(sprintf('Cache key must be a string, %s given.', get_debug_type($key)));
            }
            $validatedKeys[] = $this->validator->validateKey($key);
        }

        $success = true;
        foreach ($validatedKeys as $key) {
            if (!$this->delete($key)) {
                $success = false;
            }
        }

        return $success;
    }

    #[Override]
    public function has(string $key): bool
    {
        $validKey = $this->validator->validateKey($key);

        return $this->storage->has($validKey);
    }

    #[Override]
    public function prune(): bool
    {
        return $this->storage->prune();
    }

    /**
     * Normalizes the TTL into an absolute expiration Unix timestamp using the PSR clock.
     *
     * @param DateInterval|int|null $ttl TTL duration.
     *
     * @return int Unix timestamp, 0 for infinite, or -1 for expired.
     */
    private function calculateExpiresAt(DateInterval|int|null $ttl): int
    {
        $now = $this->clock->now();
        $defaultLifetime = $this->properties->getDefaultLifetime();

        if ($ttl === null) {
            return $defaultLifetime > 0 ? $now->getTimestamp() + $defaultLifetime : 0;
        }

        if ($ttl instanceof DateInterval) {
            $expiresAt = $now->add($ttl)->getTimestamp();

            return $expiresAt <= $now->getTimestamp() ? -1 : $expiresAt;
        }

        if ($ttl <= 0) {
            return -1;
        }

        return $now->getTimestamp() + $ttl;
    }
}
