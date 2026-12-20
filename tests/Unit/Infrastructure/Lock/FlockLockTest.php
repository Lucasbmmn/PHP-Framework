<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Lock;

use FilesystemIterator;
use Lucasbmmn\Framework\Infrastructure\Lock\Exception\LockException;
use Lucasbmmn\Framework\Infrastructure\Lock\Flock\FlockLock;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

final class FlockLockTest extends TestCase
{
    private string $lockDir;

    #[Override]
    protected function setUp(): void
    {
        $this->lockDir = sys_get_temp_dir() . '/test_lock_' . bin2hex(random_bytes(4));
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->removeDirectory($this->lockDir);
    }

    public function testAcquireAndRelease(): void
    {
        $lock = new FlockLock('test_resource', $this->lockDir, logger: new NullLogger());

        self::assertSame('test_resource', $lock->getResource());
        self::assertFalse($lock->isAcquired());

        $lock->acquire();
        self::assertTrue($lock->isAcquired());

        $lock->release();
        self::assertFalse($lock->isAcquired());

        // Idempotent release
        $lock->release();
        self::assertFalse($lock->isAcquired());
    }

    public function testSynchronizeExecutesCallbackAndReturnsValue(): void
    {
        $lock = new FlockLock('sync_resource', $this->lockDir, logger: new NullLogger());

        $executed = false;
        $result = $lock->synchronize(static function () use (&$executed, $lock): bool {
            $executed = true;

            return $lock->isAcquired();
        });

        self::assertTrue($executed);
        self::assertTrue($result);
        self::assertFalse($lock->isAcquired());
    }

    public function testSynchronizeReleasesLockEvenOnException(): void
    {
        $lock = new FlockLock('sync_exception_resource', $this->lockDir, logger: new NullLogger());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Something failed inside callback');

        try {
            $lock->synchronize(static function (): void {
                throw new RuntimeException('Something failed inside callback');
            });
        } finally {
            self::assertFalse($lock->isAcquired());
        }
    }

    public function testAutoReleaseOnDestruct(): void
    {
        $createAndHoldLock = function (): void {
            $lock = new FlockLock('destruct_resource', $this->lockDir, logger: new NullLogger(), autoRelease: true);
            $lock->acquire();
            $this->assertTrue($lock->isAcquired());
            // Lock goes out of scope here
        };

        $createAndHoldLock();

        // Second lock instance for the same resource should be able to acquire immediately
        $secondLock = new FlockLock('destruct_resource', $this->lockDir, logger: new NullLogger());
        $secondLock->acquire();
        self::assertTrue($secondLock->isAcquired());
        $secondLock->release();
    }

    public function testSanitizationHandlesSpecialCharacters(): void
    {
        $lock = new FlockLock('user:123/special?key#hash@domain', $this->lockDir, logger: new NullLogger());

        $lock->acquire();
        self::assertTrue($lock->isAcquired());
        $lock->release();
    }

    public function testCreatesLockDirectoryAutomatically(): void
    {
        $nestedDir = $this->lockDir . '/nested/locks/dir';
        self::assertDirectoryDoesNotExist($nestedDir);

        $lock = new FlockLock('dir_creation_test', $nestedDir, new NullLogger());
        $lock->acquire();
        self::assertTrue($lock->isAcquired());
        self::assertDirectoryExists($nestedDir);
        $lock->release();
    }

    public function testAcquireThrowsExceptionWhenDirectoryCannotBeCreated(): void
    {
        $filePath = tempnam(sys_get_temp_dir(), 'flock_block_');
        $lock = new FlockLock('test_resource', $filePath . '/sub_dir', new NullLogger());

        $this->expectException(LockException::class);
        $this->expectExceptionMessageIsOrContains('Failed to create lock directory');

        try {
            $lock->acquire();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }
    }

    public function testAcquireThrowsExceptionWhenFileCannotBeOpened(): void
    {
        mkdir($this->lockDir, 0o777, true);
        $resource = 'conflict_resource';
        $safeSlug = substr((string) preg_replace('/[^a-zA-Z0-9_-]/', '_', $resource), 0, 32);
        $hash = substr(hash('xxh128', $resource), 0, 16);
        $filename = sprintf('lock_%s_%s.lock', $safeSlug !== '' ? $safeSlug : 'resource', $hash);
        $lockFilePath = $this->lockDir . DIRECTORY_SEPARATOR . $filename;
        mkdir($lockFilePath, 0o777, true);

        $lock = new FlockLock($resource, $this->lockDir, new NullLogger());

        $this->expectException(LockException::class);
        $this->expectExceptionMessageIsOrContains('Failed to open lock file');

        $lock->acquire();
    }

    /**
     * Recursively removes a directory and all files contained within it.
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
                        if (is_dir($realPath)) {
                            rmdir($realPath);
                        }
                    } elseif (is_file($realPath)) {
                        unlink($realPath);
                    }
                }
            }

            if (is_dir($dir)) {
                rmdir($dir);
            }
        }
    }
}
