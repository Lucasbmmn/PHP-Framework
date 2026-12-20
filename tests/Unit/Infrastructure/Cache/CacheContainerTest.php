<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Cache;

use DateTimeZone;
use DI\ContainerBuilder;
use Lucasbmmn\Framework\Infrastructure\Cache\CacheKeyValidator;
use Lucasbmmn\Framework\Infrastructure\Cache\CacheKeyValidatorInterface;
use Lucasbmmn\Framework\Infrastructure\Cache\FileCacheAdapter;
use Lucasbmmn\Framework\Infrastructure\Cache\LoggingCacheDecorator;
use Lucasbmmn\Framework\Infrastructure\Cache\Property\FileCacheProperties;
use Lucasbmmn\Framework\Infrastructure\Cache\PrunableCacheInterface;
use Lucasbmmn\Framework\Infrastructure\Cache\Storage\CacheStorageInterface;
use Lucasbmmn\Framework\Infrastructure\Cache\Storage\FileCacheStorage;
use Lucasbmmn\Framework\Infrastructure\Clock\SystemClock;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;

final class CacheContainerTest extends TestCase
{
    public function testCacheContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Cache/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            'config' => [
                'cache' => [
                    'file' => [
                        'directory' => sys_get_temp_dir() . '/test_di_cache',
                        'default_lifetime' => 1800,
                        'namespace' => 'di_test',
                    ],
                ],
            ],
            FileCacheProperties::class => new FileCacheProperties(
                directory: sys_get_temp_dir() . '/test_di_cache',
                defaultLifetime: 1800,
                namespace: 'di_test',
            ),
            LoggerInterface::class => new NullLogger(),
            ClockInterface::class => new SystemClock(new DateTimeZone('UTC')),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $validator = $container->get(CacheKeyValidatorInterface::class);
        self::assertInstanceOf(CacheKeyValidator::class, $validator);

        $storage = $container->get(CacheStorageInterface::class);
        self::assertInstanceOf(FileCacheStorage::class, $storage);

        // CacheInterface Contract (Decorated)
        $cache = $container->get(CacheInterface::class);
        self::assertInstanceOf(LoggingCacheDecorator::class, $cache);
        self::assertInstanceOf(FileCacheAdapter::class, $cache->getInnerCache());
        self::assertInstanceOf(PrunableCacheInterface::class, $container->get(PrunableCacheInterface::class));
    }
}
