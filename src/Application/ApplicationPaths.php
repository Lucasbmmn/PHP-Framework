<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Application;

use Lucasbmmn\Framework\Util\Path;
use Override;

/**
 * Application filesystem paths and directory resolver.
 */
final readonly class ApplicationPaths implements ApplicationPathsInterface
{
    /**
     * @param string $baseDir Root application directory path.
     */
    public function __construct(
        private string $baseDir,
    ) {}

    #[Override]
    public function getBaseDir(): string
    {
        return $this->baseDir;
    }

    #[Override]
    public function resolve(string $path): string
    {
        return Path::resolve($this->baseDir, $path);
    }
}
