<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Container;

/**
 * Discovers and loads modular container definition files within directory trees.
 */
interface ModuleDefinitionScannerInterface
{
    /**
     * Scans the specified directory recursively for container.php files and returns their merged definitions.
     *
     * @param string $directory Filesystem directory path to scan recursively.
     *
     * @return array<string, mixed> Merged module service definitions.
     */
    public function scan(string $directory): array;
}
