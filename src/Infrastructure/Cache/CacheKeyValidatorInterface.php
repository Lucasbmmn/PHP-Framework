<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Cache;

use Lucasbmmn\Framework\Infrastructure\Cache\Exception\InvalidCacheKeyException;

/**
 * Contract for validating cache keys against specifications.
 *
 * @see https://www.php-fig.org/psr/psr-16/#12-definitions PSR-16 Key definitions.
 */
interface CacheKeyValidatorInterface
{
    /**
     * Validates that the provided key conforms to cache standards.
     *
     * @param string $key Cache key to validate.
     *
     * @return string The validated string key.
     *
     * @throws InvalidCacheKeyException If the key is empty or contains reserved characters.
     */
    public function validateKey(string $key): string;
}
