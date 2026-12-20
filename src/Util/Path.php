<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Util;

/**
 * Cross-platform filesystem path utility methods for detecting and resolving relative and absolute paths.
 */
final class Path
{
    /** @codeCoverageIgnoreStart */
    private function __construct() {}
    /** @codeCoverageIgnoreEnd */

    /**
     * Determines whether the given path is absolute across Unix and Windows platforms.
     *
     * @param string $path File or directory path to test.
     *
     * @return bool True if the path is absolute.
     */
    public static function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('/^[a-zA-Z]:[\\\\\/]/', $path) === 1;
    }

    /**
     * Resolves path segments against a base directory if the first segment is relative.
     *
     * @param string $baseDir  Base directory path.
     * @param string $path     First file or directory path segment to resolve.
     * @param string ...$paths Additional path segments to append.
     *
     * @return string Resolved path normalized with forward slashes.
     */
    public static function resolve(string $baseDir, string $path, string ...$paths): string
    {
        if ($path === '' || self::isAbsolute($path)) {
            $resolved = $path;
        } else {
            $resolved = self::join($baseDir, $path);
        }

        foreach ($paths as $segment) {
            if ($segment !== '') {
                $resolved = self::join($resolved, $segment);
            }
        }

        return $resolved;
    }

    /**
     * Joins two path segments into a single path.
     *
     * @param string $left  The left path segment.
     * @param string $right The right path segment to be appended.
     *
     * @return string The combined path with normalized forward slashes.
     */
    private static function join(string $left, string $right): string
    {
        return rtrim($left, '/\\') . '/' . ltrim($right, '/\\');
    }
}
