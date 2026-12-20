<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Cache;

use DateInterval;
use Override;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * PSR-16 cache decorator that logs cache hits, misses, mutations, and pruning.
 */
final readonly class LoggingCacheDecorator implements PrunableCacheInterface
{
    /**
     * @param CacheInterface  $innerCache Underlying decorated PSR-16 cache.
     * @param LoggerInterface $logger     PSR-3 logger instance.
     */
    public function __construct(
        private CacheInterface $innerCache,
        private LoggerInterface $logger,
    ) {}

    public function getInnerCache(): CacheInterface
    {
        return $this->innerCache;
    }

    #[Override]
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->innerCache->get($key, $default);
        if ($value !== $default || $this->innerCache->has($key)) {
            $this->logger->debug('Cache hit', ['key' => $key]);
        } else {
            $this->logger->debug('Cache miss', ['key' => $key]);
        }

        return $value;
    }

    #[Override]
    public function set(string $key, mixed $value, DateInterval|int|null $ttl = null): bool
    {
        $result = $this->innerCache->set($key, $value, $ttl);
        if ($result) {
            $this->logger->debug('Cache set succeeded', ['key' => $key]);
        } else {
            $this->logger->warning('Cache set failed', ['key' => $key]);
        }

        return $result;
    }

    #[Override]
    public function delete(string $key): bool
    {
        $result = $this->innerCache->delete($key);
        $this->logger->debug('Cache delete executed', ['key' => $key, 'success' => $result]);

        return $result;
    }

    #[Override]
    public function clear(): bool
    {
        $result = $this->innerCache->clear();
        $this->logger->debug('Cache clear executed', ['success' => $result]);

        return $result;
    }

    #[Override]
    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $keysArray = is_array($keys) ? $keys : iterator_to_array($keys);
        $values = $this->innerCache->getMultiple($keysArray, $default);
        $this->logger->debug('Cache get_multiple executed', ['keys' => $keysArray]);

        return $values;
    }

    /**
     * @phpstan-ignore missingType.iterableValue (PSR-16 CacheInterface defines $values without generic iterable types)
     */
    #[Override]
    public function setMultiple(iterable $values, DateInterval|int|null $ttl = null): bool
    {
        $keys = is_array($values) ? array_keys($values) : array_keys(iterator_to_array($values));
        $result = $this->innerCache->setMultiple($values, $ttl);
        if ($result) {
            $this->logger->debug('Cache set_multiple succeeded', ['keys' => $keys]);
        } else {
            $this->logger->warning('Cache set_multiple failed', ['keys' => $keys]);
        }

        return $result;
    }

    #[Override]
    public function deleteMultiple(iterable $keys): bool
    {
        $keysArray = is_array($keys) ? $keys : iterator_to_array($keys);
        $result = $this->innerCache->deleteMultiple($keysArray);
        $this->logger->debug('Cache delete_multiple executed', ['keys' => $keysArray, 'success' => $result]);

        return $result;
    }

    #[Override]
    public function has(string $key): bool
    {
        $result = $this->innerCache->has($key);
        $this->logger->debug('Cache has executed', ['key' => $key, 'exists' => $result]);

        return $result;
    }

    #[Override]
    public function prune(): bool
    {
        if ($this->innerCache instanceof PrunableCacheInterface) {
            $result = $this->innerCache->prune();
            $this->logger->debug('Cache prune executed', ['success' => $result]);

            return $result;
        }

        $this->logger->debug('Cache prune skipped', ['reason' => 'inner adapter is not prunable']);

        return true;
    }
}
