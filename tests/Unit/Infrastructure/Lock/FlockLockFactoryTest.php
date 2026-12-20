<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Lock;

use InvalidArgumentException;
use Lucasbmmn\Framework\Infrastructure\Lock\Flock\FlockLock;
use Lucasbmmn\Framework\Infrastructure\Lock\Flock\FlockLockFactory;
use Lucasbmmn\Framework\Infrastructure\Lock\LockInterface;
use Lucasbmmn\Framework\Infrastructure\Lock\Property\FlockLockProperties;
use Lucasbmmn\Framework\Util\Path;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use ReflectionProperty;

final class FlockLockFactoryTest extends TestCase
{
    public function testCreateLockReturnsFlockLockInstance(): void
    {
        $properties = new FlockLockProperties(directory: sys_get_temp_dir() . '/test_locks');
        $factory = new FlockLockFactory($properties, new NullLogger());

        $lock = $factory->createLock('resource_xyz');
        self::assertInstanceOf(FlockLock::class, $lock);
        self::assertSame('resource_xyz', $lock->getResource());
        self::assertTrue($this->getAutoRelease($lock));
    }

    public function testCreateLockFallsBackToPropertiesAutoReleaseWhenOmitted(): void
    {
        $properties = new FlockLockProperties(directory: sys_get_temp_dir() . '/test_locks', autoRelease: false);
        $factory = new FlockLockFactory($properties, new NullLogger());

        $lock = $factory->createLock('resource_no_auto');
        self::assertInstanceOf(FlockLock::class, $lock);
        self::assertFalse($this->getAutoRelease($lock));
    }

    public function testCreateLockWithExplicitAutoReleaseOverridesProperties(): void
    {
        $properties = new FlockLockProperties(directory: sys_get_temp_dir() . '/test_locks', autoRelease: true);
        $factory = new FlockLockFactory($properties, new NullLogger());

        $lock = $factory->createLock('resource_abc', autoRelease: false);
        self::assertInstanceOf(FlockLock::class, $lock);
        self::assertSame('resource_abc', $lock->getResource());
        self::assertFalse($this->getAutoRelease($lock));
    }

    public function testCreateLockWithCustomBaseDir(): void
    {
        $baseDir = sys_get_temp_dir() . '/custom_app_base';
        $properties = new FlockLockProperties(directory: 'locks/sub');
        $factory = new FlockLockFactory($properties, new NullLogger(), baseDir: $baseDir);

        $lock = $factory->createLock('custom_resource');
        self::assertInstanceOf(FlockLock::class, $lock);

        $expectedDir = Path::resolve($baseDir, 'locks/sub');
        $actualDir = new ReflectionProperty(FlockLock::class, 'directory')->getValue($lock);
        self::assertSame($expectedDir, $actualDir);
    }

    /**
     * Extracts the autoRelease property value from a FlockLock instance via reflection.
     *
     * @param LockInterface $lock Lock instance to inspect.
     *
     * @return bool Auto-release setting value.
     */
    private function getAutoRelease(LockInterface $lock): bool
    {
        if (!$lock instanceof FlockLock) {
            throw new InvalidArgumentException(sprintf('Expected %s, got %s', FlockLock::class, get_debug_type($lock)));
        }

        return (bool) new ReflectionProperty(FlockLock::class, 'autoRelease')->getValue($lock);
    }
}
