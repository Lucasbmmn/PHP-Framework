<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Config;

use Override;

/**
 * Immutable in-memory container for loaded application configuration.
 */
final readonly class ConfigProvider implements ConfigProviderInterface
{
    /**
     * @param array<string, mixed> $config Application configuration tree.
     */
    public function __construct(
        private array $config,
    ) {}

    #[Override]
    public function getConfig(): array
    {
        return $this->config;
    }
}
