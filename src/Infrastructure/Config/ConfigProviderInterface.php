<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Config;

/**
 * Contract for accessing loaded application configuration data.
 */
interface ConfigProviderInterface
{
    /**
     * Returns the loaded application configuration tree.
     *
     * @return array<string, mixed> Key-value configuration array.
     */
    public function getConfig(): array;
}
