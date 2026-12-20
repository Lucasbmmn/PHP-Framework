<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Application;

/**
 * Contract for accessing application filesystem paths and resolving paths relative to the base directory.
 */
interface ApplicationPathsInterface
{
    /**
     * Returns the root application base directory.
     *
     * @return string Absolute base directory path.
     */
    public function getBaseDir(): string;

    /**
     * Resolves a relative path against the application base directory.
     *
     * @param string $path Relative or absolute path to resolve.
     *
     * @return string Fully resolved path.
     */
    public function resolve(string $path): string;
}
