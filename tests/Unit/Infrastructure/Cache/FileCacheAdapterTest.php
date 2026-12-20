<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Cache;

use DateInterval;
use DateTimeImmutable;
use FilesystemIterator;
use Lucasbmmn\Framework\Infrastructure\Cache\CacheKeyValidator;
use Lucasbmmn\Framework\Infrastructure\Cache\Exception\InvalidCacheKeyException;
use Lucasbmmn\Framework\Infrastructure\Cache\FileCacheAdapter;
use Lucasbmmn\Framework\Infrastructure\Cache\Property\FileCacheProperties;
use Lucasbmmn\Framework\Infrastructure\Cache\Storage\FileCacheStorage;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Log\NullLogger;
use Psr\SimpleCache\InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use stdClass;

final class FileCacheAdapterTest extends TestCase
{
    private string $cacheDir;
    private FileCacheAdapter $adapter;
    private ClockInterface $clock;
    private DateTimeImmutable $currentTime;

    #[Override]
    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/test_cache_' . bin2hex(random_bytes(4));
        $this->currentTime = new DateTimeImmutable('2026-10-04 12:00:00');

        $this->clock = new class($this) implements ClockInterface {
            public function __construct(private FileCacheAdapterTest $test) {}

            #[Override]
            public function now(): DateTimeImmutable
            {
                return $this->test->getCurrentTime();
            }
        };

        $props = new FileCacheProperties(directory: $this->cacheDir, defaultLifetime: 3600, namespace: 'test');
        $storage = new FileCacheStorage($this->cacheDir, 'test', new NullLogger(), $this->clock);
        $validator = new CacheKeyValidator();
        $this->adapter = new FileCacheAdapter($props, $storage, $validator, $this->clock);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->adapter->clear();
        $this->removeDirectory($this->cacheDir);
    }

    public function getCurrentTime(): DateTimeImmutable
    {
        return $this->currentTime;
    }

    public function advanceTime(string $interval): void
    {
        $this->currentTime = $this->currentTime->modify($interval);
    }

    public function testGetSetDeleteHas(): void
    {
        self::assertFalse($this->adapter->has('foo'));
        self::assertNull($this->adapter->get('foo'));
        self::assertSame('default_val', $this->adapter->get('foo', 'default_val'));

        self::assertTrue($this->adapter->set('foo', 'bar'));
        self::assertTrue($this->adapter->has('foo'));
        self::assertSame('bar', $this->adapter->get('foo'));
        self::assertSame('bar', $this->adapter->get('foo', 'default_val'));

        self::assertTrue($this->adapter->delete('foo'));
        self::assertFalse($this->adapter->has('foo'));
    }

    public function testSetWithExplicitTtlAndDateInterval(): void
    {
        self::assertTrue($this->adapter->set('ttl_int', 'val1', 3600));
        self::assertTrue($this->adapter->has('ttl_int'));
        self::assertSame('val1', $this->adapter->get('ttl_int'));

        self::assertTrue($this->adapter->set('ttl_interval', 'val2', new DateInterval('PT1H')));
        self::assertTrue($this->adapter->has('ttl_interval'));
        self::assertSame('val2', $this->adapter->get('ttl_interval'));
    }

    public function testSetWithZeroOrNegativeTtlDeletesItem(): void
    {
        self::assertTrue($this->adapter->set('to_expire', 'val_active'));
        self::assertTrue($this->adapter->has('to_expire'));

        // Zero TTL deletes the item
        self::assertTrue($this->adapter->set('to_expire', 'val_expired', 0));
        self::assertFalse($this->adapter->has('to_expire'));
        self::assertNull($this->adapter->get('to_expire'));

        // Negative TTL deletes the item
        self::assertTrue($this->adapter->set('to_expire_neg', 'val_active'));
        self::assertTrue($this->adapter->set('to_expire_neg', 'val_expired', -10));
        self::assertFalse($this->adapter->has('to_expire_neg'));
        self::assertNull($this->adapter->get('to_expire_neg'));
    }

    public function testMultipleOperationsAndClear(): void
    {
        self::assertTrue($this->adapter->setMultiple(['k1' => 'v1', 'k2' => 'v2']));
        $results = iterator_to_array($this->adapter->getMultiple(['k1', 'k2', 'k3'], 'default'));

        self::assertSame('v1', $results['k1']);
        self::assertSame('v2', $results['k2']);
        self::assertSame('default', $results['k3']);

        self::assertTrue($this->adapter->deleteMultiple(['k1']));
        self::assertFalse($this->adapter->has('k1'));
        self::assertTrue($this->adapter->has('k2'));

        self::assertTrue($this->adapter->clear());
        self::assertFalse($this->adapter->has('k2'));
    }

    public function testMultipleOperationsRejectNonStringKeys(): void
    {
        $this->expectException(InvalidCacheKeyException::class);

        /** @var iterable<string> $keys */
        $keys = ['valid', 12345];
        $this->adapter->getMultiple($keys);
    }

    public function testSetMultipleRejectsNonStringKeys(): void
    {
        $this->expectException(InvalidCacheKeyException::class);
        $this->adapter->setMultiple([0 => 'val']);
    }

    public function testDeleteMultipleRejectsNonStringKeys(): void
    {
        $this->expectException(InvalidCacheKeyException::class);

        /** @var iterable<string> $keys */
        $keys = ['valid', 999];
        $this->adapter->deleteMultiple($keys);
    }

    public function testPruneRemovesExpiredEntriesOnly(): void
    {
        self::assertTrue($this->adapter->set('active_item', 'active_data', 3600));
        self::assertTrue($this->adapter->set('expired_item', 'expired_data', 60));

        // Advance time so that expired_item expires
        $this->advanceTime('+120 seconds');

        self::assertTrue($this->adapter->prune());

        // Active item still exists and accessible
        self::assertTrue($this->adapter->has('active_item'));
        self::assertSame('active_data', $this->adapter->get('active_item'));

        // Expired item was pruned
        self::assertFalse($this->adapter->has('expired_item'));
        self::assertNull($this->adapter->get('expired_item'));
    }

    public function testComplexTypeSerialization(): void
    {
        // Boolean false
        self::assertTrue($this->adapter->set('bool_false', false));
        self::assertTrue($this->adapter->has('bool_false'));
        self::assertFalse($this->adapter->get('bool_false'));

        // Boolean true
        self::assertTrue($this->adapter->set('bool_true', true));
        self::assertTrue($this->adapter->get('bool_true'));

        // Array
        $arrayData = ['key' => 'value', 'nested' => [1, 2, 3]];
        self::assertTrue($this->adapter->set('arr_val', $arrayData));
        self::assertSame($arrayData, $this->adapter->get('arr_val'));

        // Object
        $obj = new stdClass();
        $obj->property = 'hello';
        self::assertTrue($this->adapter->set('obj_val', $obj));
        $retrieved = $this->adapter->get('obj_val');
        self::assertInstanceOf(stdClass::class, $retrieved);
        self::assertSame('hello', $retrieved->property);
    }

    public function testInvalidKeyThrowsException(): void
    {
        $this->expectException(InvalidCacheKeyException::class);
        $this->expectException(InvalidArgumentException::class);
        $this->adapter->get('invalid:key');
    }

    public function testEmptyKeyThrowsException(): void
    {
        $this->expectException(InvalidCacheKeyException::class);
        $this->expectExceptionMessageIs('Cache key cannot be empty.');
        $this->adapter->set('', 'value');
    }

    #[DataProvider('reservedCharactersProvider')]
    public function testReservedCharactersThrowException(string $char): void
    {
        $key = "bad{$char}key";
        $this->expectException(InvalidCacheKeyException::class);
        $this->expectExceptionMessageIs("Cache key \"$key\" contains reserved characters: {}()/\\@:");
        $this->adapter->has($key);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function reservedCharactersProvider(): iterable
    {
        return [
            'open brace' => ['{'],
            'close brace' => ['}'],
            'open parenthesis' => ['('],
            'close parenthesis' => [')'],
            'forward slash' => ['/'],
            'backslash' => ['\\'],
            'at symbol' => ['@'],
            'colon' => [':'],
        ];
    }

    public function testWithoutNamespace(): void
    {
        $props = new FileCacheProperties(directory: $this->cacheDir . '_no_ns', defaultLifetime: 1800, namespace: '');
        $storage = new FileCacheStorage($this->cacheDir . '_no_ns', '', new NullLogger(), $this->clock);
        $validator = new CacheKeyValidator();
        $adapter = new FileCacheAdapter($props, $storage, $validator, $this->clock);

        self::assertTrue($adapter->set('simple_key', 'simple_value'));
        self::assertTrue($adapter->has('simple_key'));
        self::assertSame('simple_value', $adapter->get('simple_key'));
        self::assertTrue($adapter->clear());
        self::assertFalse($adapter->has('simple_key'));

        $this->removeDirectory($this->cacheDir . '_no_ns');
    }

    /**
     * Recursively deletes a directory and all of its contents.
     *
     * @param string $dir Filesystem path to the directory to delete.
     */
    private function removeDirectory(string $dir): void
    {
        if (is_dir($dir)) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );

            /** @var SplFileInfo $file */
            foreach ($files as $file) {
                $realPath = $file->getRealPath();
                if ($realPath !== false) {
                    if ($file->isDir()) {
                        rmdir($realPath);
                    } else {
                        unlink($realPath);
                    }
                }
            }

            rmdir($dir);
        }
    }
}
