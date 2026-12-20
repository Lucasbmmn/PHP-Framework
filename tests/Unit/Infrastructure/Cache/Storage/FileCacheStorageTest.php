<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Cache\Storage;

use DateTimeImmutable;
use FilesystemIterator;
use Lucasbmmn\Framework\Infrastructure\Cache\Storage\CacheEntry;
use Lucasbmmn\Framework\Infrastructure\Cache\Storage\FileCacheStorage;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Log\NullLogger;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class FileCacheStorageTest extends TestCase
{
    private string $cacheDir;
    private FileCacheStorage $storage;
    private DateTimeImmutable $currentTime;

    #[Override]
    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/test_storage_' . bin2hex(random_bytes(4));
        $this->currentTime = new DateTimeImmutable('2026-10-04 12:00:00');

        $clock = new readonly class($this) implements ClockInterface {
            public function __construct(private FileCacheStorageTest $test) {}

            #[Override]
            public function now(): DateTimeImmutable
            {
                return $this->test->getCurrentTime();
            }
        };

        $this->storage = new FileCacheStorage($this->cacheDir, 'test_ns', new NullLogger(), $clock);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->storage->clear();
        if (is_dir($this->cacheDir)) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($this->cacheDir, FilesystemIterator::SKIP_DOTS),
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
            rmdir($this->cacheDir);
        }
    }

    public function getCurrentTime(): DateTimeImmutable
    {
        return $this->currentTime;
    }

    public function advanceTime(string $interval): void
    {
        $this->currentTime = $this->currentTime->modify($interval);
    }

    public function testWriteReadDelete(): void
    {
        self::assertFalse($this->storage->has('key1'));
        self::assertNull($this->storage->read('key1'));

        self::assertTrue($this->storage->write('key1', $this->currentTime->getTimestamp() + 3600, 'stored_val'));
        self::assertTrue($this->storage->has('key1'));

        $entry = $this->storage->read('key1');
        self::assertInstanceOf(CacheEntry::class, $entry);
        self::assertSame('stored_val', $entry->value);

        self::assertTrue($this->storage->delete('key1'));
        self::assertFalse($this->storage->has('key1'));
        self::assertNull($this->storage->read('key1'));
    }

    public function testExpiredEntryReturnsNullAndCleansUp(): void
    {
        self::assertTrue($this->storage->write('expiring_key', $this->currentTime->getTimestamp() + 300, 'val'));
        self::assertTrue($this->storage->has('expiring_key'));

        // Advance time beyond expiration
        $this->advanceTime('+301 seconds');

        self::assertFalse($this->storage->has('expiring_key'));
        self::assertNull($this->storage->read('expiring_key'));
    }

    public function testCorruptedFileReturnsNullAndCleansUp(): void
    {
        self::assertTrue($this->storage->write('corrupt_key', $this->currentTime->getTimestamp() + 3600, 'clean_val'));

        // Find the written cache file and corrupt it
        $cacheFile = $this->findFirstCacheFile();
        self::assertNotNull($cacheFile);
        file_put_contents($cacheFile, ($this->currentTime->getTimestamp() + 3600) . "\n{invalid_serialized_data}");

        self::assertNull($this->storage->read('corrupt_key'));
        self::assertFalse($this->storage->has('corrupt_key'));
    }

    public function testTamperedPayloadReturnsNullAndCleansUp(): void
    {
        self::assertTrue($this->storage->write('tampered_key', $this->currentTime->getTimestamp() + 3600, 'clean_val'));

        // Find the written cache file and corrupt the payload while preserving original checksum
        $cacheFile = $this->findFirstCacheFile();
        self::assertNotNull($cacheFile);
        $content = (string) file_get_contents($cacheFile);
        file_put_contents($cacheFile, $content . '_corrupted');

        self::assertNull($this->storage->read('tampered_key'));
        self::assertFalse($this->storage->has('tampered_key'));
    }

    public function testPruneRemovesExpiredOnly(): void
    {
        self::assertTrue($this->storage->write('active', $this->currentTime->getTimestamp() + 600, 'active_data'));
        self::assertTrue($this->storage->write('expired', $this->currentTime->getTimestamp() + 100, 'expired_data'));

        // Advance time so that 'expired' expires but 'active' remains valid
        $this->advanceTime('+150 seconds');

        self::assertTrue($this->storage->prune());

        self::assertTrue($this->storage->has('active'));
        $activeEntry = $this->storage->read('active');
        self::assertNotNull($activeEntry);
        self::assertSame('active_data', $activeEntry->value);

        self::assertFalse($this->storage->has('expired'));
        self::assertNull($this->storage->read('expired'));
    }

    public function testEmptyOrInvalidHeaderFileReturnsFalse(): void
    {
        self::assertTrue($this->storage->write('empty_key', $this->currentTime->getTimestamp() + 3600, 'val'));

        $cacheFile = $this->findFirstCacheFile();
        self::assertNotNull($cacheFile);
        file_put_contents($cacheFile, '');

        self::assertFalse($this->storage->has('empty_key'));
        self::assertNull($this->storage->read('empty_key'));
    }

    private function findFirstCacheFile(): ?string
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->cacheDir, FilesystemIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'cache') {
                return $file->getPathname();
            }
        }

        return null;
    }
}
