<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Routing;

use FastRoute\Dispatcher;
use FastRoute\RouteCollector;
use Lucasbmmn\Framework\Application\ApplicationPaths;
use Lucasbmmn\Framework\Application\ApplicationPathsInterface;
use Lucasbmmn\Framework\Application\Property\AppProperties;
use Lucasbmmn\Framework\Infrastructure\Config\Enum\EnvironmentEnum;
use Lucasbmmn\Framework\Presentation\Routing\RouteLoaderInterface;
use Lucasbmmn\Framework\Presentation\Routing\RouterFactory;
use PHPUnit\Framework\TestCase;

final class RouterFactoryTest extends TestCase
{
    public function testCreateDispatcherInDevelopment(): void
    {
        $mockLoader = $this->createMock(RouteLoaderInterface::class);
        $mockLoader->expects(self::once())
            ->method('loadRoutes')
            ->willReturnCallback(static fn (RouteCollector $collector) => $collector->addRoute('GET', '/test', 'handler'));

        $cacheDir = sys_get_temp_dir() . '/test-cache';
        $appProperties = new AppProperties(
            env: EnvironmentEnum::DEVELOPMENT,
            debug: true,
            cacheDir: $cacheDir,
        );

        $paths = new ApplicationPaths(sys_get_temp_dir());
        $factory = new RouterFactory($mockLoader, $appProperties, $paths);
        $dispatcher = $factory->createDispatcher();

        $routeInfo = $dispatcher->dispatch('GET', '/test');
        self::assertSame(Dispatcher::FOUND, $routeInfo[0]);
        self::assertSame('handler', $routeInfo[1]);

        $routeInfo = $dispatcher->dispatch('GET', '/non-existent');
        self::assertSame(Dispatcher::NOT_FOUND, $routeInfo[0]);
    }

    public function testCreateDispatcherInProductionCreatesCacheDirectory(): void
    {
        $cacheDir = sys_get_temp_dir() . '/router_factory_test_' . uniqid();

        $mockLoader = $this->createMock(RouteLoaderInterface::class);
        $mockLoader->expects(self::once())
            ->method('loadRoutes')
            ->willReturnCallback(static fn (RouteCollector $collector) => $collector->addRoute('GET', '/prod-test', 'prod-handler'));

        $appProperties = new AppProperties(
            env: EnvironmentEnum::PRODUCTION,
            debug: false,
            cacheDir: $cacheDir,
        );

        $paths = new ApplicationPaths(sys_get_temp_dir());
        $factory = new RouterFactory($mockLoader, $appProperties, $paths);
        $dispatcher = $factory->createDispatcher();

        self::assertDirectoryExists($cacheDir);

        $routeInfo = $dispatcher->dispatch('GET', '/prod-test');
        self::assertSame(Dispatcher::FOUND, $routeInfo[0]);

        // Cleanup
        if (file_exists($cacheDir . '/routes.cache.php')) {
            unlink($cacheDir . '/routes.cache.php');
        }
        if (is_dir($cacheDir)) {
            rmdir($cacheDir);
        }
    }

    public function testCreateDispatcherWithApplicationPathsResolvesRelativeCacheDir(): void
    {
        $baseDir = sys_get_temp_dir() . '/router_factory_base_' . uniqid();
        mkdir($baseDir, 0o775, true);

        $mockPaths = $this->createMock(ApplicationPathsInterface::class);
        $mockPaths->expects(self::atLeastOnce())
            ->method('resolve')
            ->with('var/cache')
            ->willReturn($baseDir . '/var/cache');

        $mockLoader = $this->createMock(RouteLoaderInterface::class);
        $mockLoader->expects(self::once())
            ->method('loadRoutes')
            ->willReturnCallback(static fn (RouteCollector $collector) => $collector->addRoute('GET', '/path-test', 'handler'));

        $appProperties = new AppProperties(
            env: EnvironmentEnum::PRODUCTION,
            debug: false,
            cacheDir: 'var/cache',
        );

        $factory = new RouterFactory($mockLoader, $appProperties, $mockPaths);
        $dispatcher = $factory->createDispatcher();

        self::assertDirectoryExists($baseDir . '/var/cache');

        $routeInfo = $dispatcher->dispatch('GET', '/path-test');
        self::assertSame(Dispatcher::FOUND, $routeInfo[0]);

        // Cleanup
        if (file_exists($baseDir . '/var/cache/routes.cache.php')) {
            unlink($baseDir . '/var/cache/routes.cache.php');
        }
        if (is_dir($baseDir . '/var/cache')) {
            rmdir($baseDir . '/var/cache');
        }
        if (is_dir($baseDir . '/var')) {
            rmdir($baseDir . '/var');
        }
        if (is_dir($baseDir)) {
            rmdir($baseDir);
        }
    }
}
