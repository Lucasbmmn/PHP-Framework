<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Infrastructure\Cache\CacheKeyValidator;
use Lucasbmmn\Framework\Infrastructure\Cache\CacheKeyValidatorInterface;
use Lucasbmmn\Framework\Infrastructure\Cache\FileCacheAdapter;
use Lucasbmmn\Framework\Infrastructure\Cache\LoggingCacheDecorator;
use Lucasbmmn\Framework\Infrastructure\Cache\Property\FileCacheProperties;
use Lucasbmmn\Framework\Infrastructure\Cache\PrunableCacheInterface;
use Lucasbmmn\Framework\Infrastructure\Cache\Storage\CacheStorageInterface;
use Lucasbmmn\Framework\Infrastructure\Cache\Storage\FileCacheStorage;
use Lucasbmmn\Framework\Util\Path;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

use function DI\autowire;
use function DI\get;

return [
    CacheKeyValidatorInterface::class => autowire(CacheKeyValidator::class),

    CacheStorageInterface::class => static function (ContainerInterface $c): CacheStorageInterface {
        /** @var FileCacheProperties $properties */
        $properties = $c->get(FileCacheProperties::class);
        $baseDir = dirname(__DIR__, 3);
        $directory = Path::resolve($baseDir, $properties->getDirectory());

        /** @var LoggerInterface $logger */
        $logger = $c->get(LoggerInterface::class);

        /** @var ClockInterface $clock */
        $clock = $c->get(ClockInterface::class);

        return new FileCacheStorage(
            directory: $directory,
            namespace: $properties->getNamespace(),
            logger: $logger,
            clock: $clock,
        );
    },

    CacheInterface::class => static function (ContainerInterface $c): CacheInterface {
        /** @var FileCacheProperties $properties */
        $properties = $c->get(FileCacheProperties::class);

        /** @var CacheStorageInterface $storage */
        $storage = $c->get(CacheStorageInterface::class);

        /** @var CacheKeyValidatorInterface $validator */
        $validator = $c->get(CacheKeyValidatorInterface::class);

        /** @var ClockInterface $clock */
        $clock = $c->get(ClockInterface::class);

        $adapter = new FileCacheAdapter(
            properties: $properties,
            storage: $storage,
            validator: $validator,
            clock: $clock,
        );

        /** @var LoggerInterface $logger */
        $logger = $c->get(LoggerInterface::class);

        return new LoggingCacheDecorator(
            innerCache: $adapter,
            logger: $logger,
        );
    },

    PrunableCacheInterface::class => get(CacheInterface::class),
];
