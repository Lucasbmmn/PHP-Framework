<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Cache\Storage;

use FilesystemIterator;
use Override;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Filesystem storage engine for cached data.
 *
 * Handles directory sharding, atomic writes, expiration checks, and background pruning.
 */
final readonly class FileCacheStorage implements CacheStorageInterface
{
    private string $storageDir;

    /**
     * @param string          $directory Base filesystem directory for cache files.
     * @param string          $namespace Optional namespace prefix to isolate domains.
     * @param LoggerInterface $logger    PSR-3 logger instance.
     * @param ClockInterface  $clock     PSR-20 clock instance.
     */
    public function __construct(
        string $directory,
        string $namespace,
        private LoggerInterface $logger,
        private ClockInterface $clock,
    ) {
        if ($namespace !== '') {
            $safeNamespace = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $namespace)
                . '_' . substr(hash('sha256', $namespace), 0, 8);
            $this->storageDir = $directory . DIRECTORY_SEPARATOR . $safeNamespace;
        } else {
            $this->storageDir = $directory;
        }
    }

    #[Override]
    public function read(string $key): ?CacheEntry
    {
        $filePath = $this->getFilePath($key);
        if (!is_file($filePath)) {
            return null;
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            return null;
        }

        $delimiterPos = strpos($content, "\n");
        if ($delimiterPos === false) {
            unlink($filePath);

            return null;
        }

        $expiresAt = (int) substr($content, 0, $delimiterPos);
        $now = $this->clock->now()->getTimestamp();

        if ($expiresAt !== 0 && $expiresAt < $now) {
            unlink($filePath);

            return null;
        }

        $secondDelimiterPos = strpos($content, "\n", $delimiterPos + 1);
        if ($secondDelimiterPos === false) {
            $this->logger->warning('Cache entry corrupted: {key}', ['key' => $key, 'reason' => 'invalid_header']);
            unlink($filePath);

            return null;
        }

        $checksum = substr($content, $delimiterPos + 1, $secondDelimiterPos - $delimiterPos - 1);
        $serialized = substr($content, $secondDelimiterPos + 1);

        if (!hash_equals($checksum, hash('sha256', $serialized))) {
            $this->logger->warning('Cache entry corrupted: {key}', ['key' => $key, 'reason' => 'checksum_mismatch']);
            unlink($filePath);

            return null;
        }

        $value = unserialize($serialized, ['allowed_classes' => true]);

        if ($value === false && $serialized !== serialize(false)) {
            $this->logger->warning('Cache entry corrupted: {key}', ['key' => $key, 'reason' => 'unserialize_failed']);
            unlink($filePath);

            return null;
        }

        return new CacheEntry($value);
    }

    #[Override]
    public function has(string $key): bool
    {
        $filePath = $this->getFilePath($key);
        if (!is_file($filePath)) {
            return false;
        }

        if ($this->isExpired($filePath, $this->clock->now()->getTimestamp())) {
            unlink($filePath);

            return false;
        }

        return true;
    }

    #[Override]
    public function write(string $key, int $expiresAt, mixed $value): bool
    {
        $filePath = $this->getFilePath($key);
        $dir = dirname($filePath);

        if (!is_dir($dir) && !mkdir($dir, 0o777, true) && !is_dir($dir)) {
            $this->logger->error('Failed to create cache directory: {path}', ['path' => $dir]);

            return false;
        }

        $serialized = serialize($value);
        $checksum = hash('sha256', $serialized);
        $payload = $expiresAt . "\n" . $checksum . "\n" . $serialized;
        $tmpFile = $filePath . '.' . bin2hex(random_bytes(8)) . '.tmp';

        if (file_put_contents($tmpFile, $payload, LOCK_EX) === false) {
            $this->logger->error('Failed to write temporary cache file: {file}', ['file' => $tmpFile]);

            return false;
        }

        if (!rename($tmpFile, $filePath)) {
            if (is_file($filePath)) {
                unlink($filePath);
            }
            if (!rename($tmpFile, $filePath)) {
                $this->logger->error('Failed to atomically rename cache file to: {file}', ['file' => $filePath]);
                if (is_file($tmpFile)) {
                    unlink($tmpFile);
                }

                return false;
            }
        }

        return true;
    }

    #[Override]
    public function delete(string $key): bool
    {
        $filePath = $this->getFilePath($key);

        return !is_file($filePath) || unlink($filePath);
    }

    #[Override]
    public function clear(): bool
    {
        if (!is_dir($this->storageDir)) {
            return true;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->storageDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        $success = true;
        foreach ($iterator as $item) {
            if (!$item instanceof SplFileInfo) {
                continue;
            }
            $deleted = $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            if (!$deleted) {
                $success = false;
            }
        }

        return $success;
    }

    #[Override]
    public function prune(): bool
    {
        if (!is_dir($this->storageDir)) {
            return true;
        }

        $now = $this->clock->now()->getTimestamp();
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->storageDir, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file instanceof SplFileInfo) {
                if ($file->isFile() && $file->getExtension() === 'cache' && $this->isExpired($file->getPathname(), $now)) {
                    unlink($file->getPathname());
                }
            }
        }

        return true;
    }

    /**
     * Checks if a cache file has expired or has a malformed header by reading only the first 32 bytes.
     *
     * @param string $filePath Absolute path to the cache file.
     * @param int    $now      Current Unix timestamp.
     *
     * @return bool True if expired or malformed, false otherwise.
     */
    private function isExpired(string $filePath, int $now): bool
    {
        if (!is_file($filePath)) {
            return true;
        }

        $header = file_get_contents($filePath, false, null, 0, 32);
        if ($header === false) {
            return true;
        }

        $pos = strpos($header, "\n");
        if ($pos === false) {
            return true;
        }

        $expiresAt = (int) substr($header, 0, $pos);

        return $expiresAt !== 0 && $expiresAt < $now;
    }

    /**
     * Computes the sharded filesystem path for a given key.
     *
     * @param string $key Cache key.
     *
     * @return string Path to the cache file.
     */
    private function getFilePath(string $key): string
    {
        $hash = hash('sha256', $key);
        $subDir = substr($hash, 0, 2);

        return $this->storageDir . DIRECTORY_SEPARATOR . $subDir . DIRECTORY_SEPARATOR . $hash . '.cache';
    }
}
