<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Cache;

use Lucasbmmn\Framework\Infrastructure\Cache\LoggingCacheDecorator;
use Lucasbmmn\Framework\Infrastructure\Cache\PrunableCacheInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;

interface MockPrunableCache extends CacheInterface, PrunableCacheInterface {}

final class LoggingCacheDecoratorTest extends TestCase
{
    public function testDelegatesCacheOperations(): void
    {
        $mockCache = $this->createMock(MockPrunableCache::class);
        $mockCache->expects(self::once())
            ->method('get')
            ->with('key', null)
            ->willReturn('val');
        $mockCache->expects(self::once())
            ->method('set')
            ->with('key', 'val', 3600)
            ->willReturn(true);
        $mockCache->expects(self::once())
            ->method('delete')
            ->with('key')
            ->willReturn(true);
        $mockCache->expects(self::once())
            ->method('clear')
            ->willReturn(true);
        $mockCache->expects(self::once())
            ->method('has')
            ->with('key')
            ->willReturn(true);
        $mockCache->expects(self::once())
            ->method('prune')
            ->willReturn(true);

        $decorator = new LoggingCacheDecorator($mockCache, new NullLogger());

        self::assertSame($mockCache, $decorator->getInnerCache());
        self::assertSame('val', $decorator->get('key'));
        self::assertTrue($decorator->set('key', 'val', 3600));
        self::assertTrue($decorator->delete('key'));
        self::assertTrue($decorator->clear());
        self::assertTrue($decorator->has('key'));
        self::assertTrue($decorator->prune());
    }

    public function testCacheHitLogsDebug(): void
    {
        $mockCache = $this->createMock(CacheInterface::class);
        $mockCache->expects(self::once())
            ->method('get')
            ->with('existing_key', 'default_val')
            ->willReturn('cached_val');

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('debug')
            ->with('Cache hit', ['key' => 'existing_key']);

        $decorator = new LoggingCacheDecorator($mockCache, $mockLogger);

        self::assertSame('cached_val', $decorator->get('existing_key', 'default_val'));
    }

    public function testCacheMissLogsDebug(): void
    {
        $mockCache = $this->createMock(CacheInterface::class);
        $mockCache->expects(self::once())
            ->method('get')
            ->with('missing_key', 'default_val')
            ->willReturn('default_val');

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('debug')
            ->with('Cache miss', ['key' => 'missing_key']);

        $decorator = new LoggingCacheDecorator($mockCache, $mockLogger);

        self::assertSame('default_val', $decorator->get('missing_key', 'default_val'));
    }

    public function testFailedSetLogsWarning(): void
    {
        $mockCache = $this->createMock(CacheInterface::class);
        $mockCache->expects(self::once())
            ->method('set')
            ->with('fail_key', 'val', null)
            ->willReturn(false);

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('warning')
            ->with('Cache set failed', ['key' => 'fail_key']);

        $decorator = new LoggingCacheDecorator($mockCache, $mockLogger);

        self::assertFalse($decorator->set('fail_key', 'val'));
    }

    public function testDelegatesMultipleOperations(): void
    {
        $mockCache = $this->createMock(CacheInterface::class);
        $mockCache->expects(self::once())
            ->method('getMultiple')
            ->with(['k1', 'k2'], null)
            ->willReturn(['k1' => 'v1', 'k2' => 'v2']);
        $mockCache->expects(self::once())
            ->method('setMultiple')
            ->with(['k1' => 'v1'], 60)
            ->willReturn(true);
        $mockCache->expects(self::once())
            ->method('deleteMultiple')
            ->with(['k1'])
            ->willReturn(true);

        $decorator = new LoggingCacheDecorator($mockCache, new NullLogger());

        self::assertSame(['k1' => 'v1', 'k2' => 'v2'], $decorator->getMultiple(['k1', 'k2']));
        self::assertTrue($decorator->setMultiple(['k1' => 'v1'], 60));
        self::assertTrue($decorator->deleteMultiple(['k1']));
        self::assertTrue($decorator->prune()); // Non-prunable inner cache skips safely
    }

    public function testGetMultipleLogsKeysInContext(): void
    {
        $mockCache = $this->createMock(CacheInterface::class);
        $mockCache->expects(self::once())
            ->method('getMultiple')
            ->with(['k1', 'k2'], null)
            ->willReturn(['k1' => 'v1', 'k2' => 'v2']);

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('debug')
            ->with('Cache get_multiple executed', ['keys' => ['k1', 'k2']]);

        $decorator = new LoggingCacheDecorator($mockCache, $mockLogger);

        self::assertSame(['k1' => 'v1', 'k2' => 'v2'], $decorator->getMultiple(['k1', 'k2']));
    }

    public function testDeleteMultipleLogsKeysInContext(): void
    {
        $mockCache = $this->createMock(CacheInterface::class);
        $mockCache->expects(self::once())
            ->method('deleteMultiple')
            ->with(['k1', 'k2'])
            ->willReturn(true);

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('debug')
            ->with('Cache delete_multiple executed', ['keys' => ['k1', 'k2'], 'success' => true]);

        $decorator = new LoggingCacheDecorator($mockCache, $mockLogger);

        self::assertTrue($decorator->deleteMultiple(['k1', 'k2']));
    }

    public function testFailedSetMultipleLogsWarning(): void
    {
        $mockCache = $this->createMock(CacheInterface::class);
        $mockCache->expects(self::once())
            ->method('setMultiple')
            ->with(['k1' => 'v1'], null)
            ->willReturn(false);

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('warning')
            ->with('Cache set_multiple failed', ['keys' => ['k1']]);

        $decorator = new LoggingCacheDecorator($mockCache, $mockLogger);

        self::assertFalse($decorator->setMultiple(['k1' => 'v1']));
    }

    public function testFailedPruneLogsDebug(): void
    {
        $mockCache = $this->createMock(MockPrunableCache::class);
        $mockCache->expects(self::once())
            ->method('prune')
            ->willReturn(false);

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('debug')
            ->with('Cache prune executed', ['success' => false]);

        $decorator = new LoggingCacheDecorator($mockCache, $mockLogger);

        self::assertFalse($decorator->prune());
    }
}
