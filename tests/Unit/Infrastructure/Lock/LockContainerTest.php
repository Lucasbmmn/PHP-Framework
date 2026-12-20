<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Lock;

use DI\ContainerBuilder;
use Lucasbmmn\Framework\Infrastructure\Lock\Flock\FlockLockFactory;
use Lucasbmmn\Framework\Infrastructure\Lock\LockFactoryInterface;
use Lucasbmmn\Framework\Infrastructure\Lock\Property\FlockLockProperties;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class LockContainerTest extends TestCase
{
    public function testLockContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Lock/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            'config' => [
                'lock' => [
                    'flock' => [
                        'directory' => sys_get_temp_dir() . '/test_di_lock',
                        'auto_release' => true,
                    ],
                ],
            ],
            FlockLockProperties::class => new FlockLockProperties(
                directory: sys_get_temp_dir() . '/test_di_lock',
                autoRelease: true,
            ),
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        self::assertInstanceOf(FlockLockFactory::class, $container->get(FlockLockFactory::class));
        self::assertInstanceOf(LockFactoryInterface::class, $container->get(LockFactoryInterface::class));
    }

    public function testLockContainerDefinitionsWithDefaults(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Lock/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        self::assertInstanceOf(LockFactoryInterface::class, $container->get(LockFactoryInterface::class));
    }
}
