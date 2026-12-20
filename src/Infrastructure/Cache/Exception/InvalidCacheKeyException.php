<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Cache\Exception;

use Lucasbmmn\Framework\Exception\FrameworkExceptionInterface;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Psr\SimpleCache\InvalidArgumentException as PsrInvalidArgumentException;

/**
 * Thrown when an invalid key or argument is supplied to the cache backend.
 *
 * @see https://www.php-fig.org/psr/psr-16/#12-definitions PSR-16 Key definitions.
 */
final class InvalidCacheKeyException extends InvalidArgumentException implements PsrInvalidArgumentException, FrameworkExceptionInterface {}
