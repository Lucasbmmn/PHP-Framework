<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Application\Property;

use Lucasbmmn\Framework\Infrastructure\Config\Enum\EnvironmentEnum;
use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Core application configuration properties defining environment, debug mode, and directories.
 */
#[Property('app')]
final readonly class AppProperties
{
    /**
     * @param EnvironmentEnum $env      Application deployment environment.
     * @param bool            $debug    Whether debug mode is enabled.
     * @param string          $cacheDir Directory path for caching files.
     * @param string          $srcDir   Source code root directory path.
     */
    public function __construct(
        private EnvironmentEnum $env = EnvironmentEnum::PRODUCTION,
        private bool $debug = false,
        private string $cacheDir = 'var/cache',
        private string $srcDir = 'src',
    ) {}

    public function getEnv(): EnvironmentEnum
    {
        return $this->env;
    }

    public function isDebug(): bool
    {
        return $this->debug;
    }

    public function getCacheDir(): string
    {
        return $this->cacheDir;
    }

    public function getSrcDir(): string
    {
        return $this->srcDir;
    }
}
