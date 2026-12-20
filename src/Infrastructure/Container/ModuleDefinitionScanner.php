<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Container;

use Lucasbmmn\Framework\Exception\LogicException;
use Override;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Discovers and loads modular container.php service definition files within directory trees.
 */
final class ModuleDefinitionScanner implements ModuleDefinitionScannerInterface
{
    #[Override]
    public function scan(string $directory): array
    {
        $definitions = [];

        if (!is_dir($directory)) {
            return $definitions;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory),
        );

        foreach ($iterator as $file) {
            if ($file instanceof SplFileInfo) {
                if ($file->isFile() && $file->getFilename() === 'container.php') {
                    $moduleDefinitions = require $file->getPathname();
                    if (!is_array($moduleDefinitions)) {
                        throw new LogicException(
                            sprintf(
                                'Module container file "%s" must return an array of service definitions, got "%s".',
                                $file->getPathname(),
                                get_debug_type($moduleDefinitions),
                            ),
                        );
                    }
                    $definitions = array_replace($definitions, $moduleDefinitions);
                }
            }
        }

        /** @var array<string, mixed> $definitions */
        return $definitions;
    }
}
