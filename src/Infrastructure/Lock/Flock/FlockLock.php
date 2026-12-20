<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Lock\Flock;

use Lucasbmmn\Framework\Infrastructure\Lock\Exception\LockAcquisitionException;
use Lucasbmmn\Framework\Infrastructure\Lock\Exception\LockException;
use Lucasbmmn\Framework\Infrastructure\Lock\LockInterface;
use Lucasbmmn\Framework\Util\Path;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Advisory file lock implementation using PHP's flock function for cross-process mutual exclusion.
 */
final class FlockLock implements LockInterface
{
    /** @var resource|null */
    private mixed $handle = null;
    private bool $isAcquired = false;

    /**
     * @param string          $resource    Unique resource identifier to lock.
     * @param string          $directory   Filesystem directory path for storing lock files.
     * @param LoggerInterface $logger      PSR-3 logger instance.
     * @param bool            $autoRelease Whether to automatically release the lock on object destruction.
     */
    public function __construct(
        private readonly string $resource,
        private readonly string $directory,
        private readonly LoggerInterface $logger,
        private readonly bool $autoRelease = true,
    ) {}

    /**
     * Automatically releases the lock on garbage collection if auto-release is enabled.
     */
    public function __destruct()
    {
        if ($this->autoRelease && $this->isAcquired) {
            $this->release();
        }
    }

    #[Override]
    public function synchronize(callable $callback): mixed
    {
        $this->acquire();

        try {
            return $callback();
        } finally {
            $this->release();
        }
    }

    #[Override]
    public function acquire(): void
    {
        if (!$this->isAcquired) {
            if (!is_dir($this->directory)) {
                $this->assertDirectoryCanBeCreated($this->directory);
                if (!mkdir($this->directory, 0o777, true) && !is_dir($this->directory)) {
                    throw new LockException("Failed to create lock directory '$this->directory'.");
                }
            }

            $filePath = $this->getLockFilePath();
            if (is_dir($filePath)) {
                $this->logger->error('Failed to open lock file', [
                    'resource' => $this->resource,
                    'file' => $filePath,
                ]);

                throw new LockException("Failed to open lock file '$filePath': path is a directory.");
            }

            $handle = fopen($filePath, 'c');
            if ($handle === false) {
                $this->logger->error('Failed to open lock file', [
                    'resource' => $this->resource,
                    'file' => $filePath,
                ]);

                throw new LockException("Failed to open lock file '$filePath'.");
            }

            $this->logger->debug('Acquiring flock for resource', [
                'resource' => $this->resource,
                'file' => $filePath,
            ]);

            if (!flock($handle, LOCK_EX)) {
                fclose($handle);
                $this->logger->error('Failed to acquire flock for resource', [
                    'resource' => $this->resource,
                    'file' => $filePath,
                ]);

                throw new LockAcquisitionException("Failed to acquire lock for resource '$this->resource'.");
            }

            $this->handle = $handle;
            $this->isAcquired = true;
            $this->logger->debug('Successfully acquired flock for resource', [
                'resource' => $this->resource,
            ]);
        }
    }

    #[Override]
    public function release(): void
    {
        if ($this->isAcquired) {
            if (is_resource($this->handle)) {
                flock($this->handle, LOCK_UN);
                fclose($this->handle);
            }

            $this->handle = null;
            $this->isAcquired = false;
            $this->logger->debug('Released flock for resource', [
                'resource' => $this->resource,
            ]);
        }
    }

    #[Override]
    public function isAcquired(): bool
    {
        return $this->isAcquired;
    }

    #[Override]
    public function getResource(): string
    {
        return $this->resource;
    }

    /**
     * Verifies that the nearest existing ancestor in the filesystem hierarchy is a directory.
     *
     * @param string $directory Target directory path to validate.
     *
     * @throws LockException When an existing ancestor in the path hierarchy is a file.
     */
    private function assertDirectoryCanBeCreated(string $directory): void
    {
        $ancestor = $directory;
        while (!file_exists($ancestor) && dirname($ancestor) !== $ancestor) {
            $ancestor = dirname($ancestor);
        }

        if (is_file($ancestor)) {
            throw new LockException("Failed to create lock directory '$directory': '$ancestor' is a file.");
        }
    }

    /**
     * Computes a sanitized, collision-resistant lock file path based on the resource slug and hash.
     *
     * @return string Absolute lock file path.
     */
    private function getLockFilePath(): string
    {
        $safeSlug = substr((string) preg_replace('/[^a-zA-Z0-9_-]/', '_', $this->resource), 0, 32);
        $hash = substr(hash('xxh128', $this->resource), 0, 16);
        $filename = sprintf('lock_%s_%s.lock', $safeSlug !== '' ? $safeSlug : 'resource', $hash);

        return Path::resolve($this->directory, $filename);
    }
}
