<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Cache;

use Lucasbmmn\Framework\Infrastructure\Cache\Exception\InvalidCacheKeyException;
use Override;

/**
 * Validates cache keys according to PSR-16 specifications.
 *
 * @see https://www.php-fig.org/psr/psr-16/#12-definitions PSR-16 Key definitions.
 */
final class CacheKeyValidator implements CacheKeyValidatorInterface
{
    #[Override]
    public function validateKey(string $key): string
    {
        if ($key === '') {
            throw new InvalidCacheKeyException('Cache key cannot be empty.');
        }

        if (preg_match('/[{}()\/\\\@:]/', $key) === 1) {
            throw new InvalidCacheKeyException(sprintf('Cache key "%s" contains reserved characters: {}()/\@:', $key));
        }

        return $key;
    }
}
