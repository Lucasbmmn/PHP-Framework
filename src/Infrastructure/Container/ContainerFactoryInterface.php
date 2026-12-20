<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Container;

use Lucasbmmn\Framework\Exception\RuntimeException;
use Psr\Container\ContainerInterface;

/**
 * Contract for assembling and building the PSR-11 dependency injection container.
 */
interface ContainerFactoryInterface
{
    /**
     * Builds and returns the configured PSR-11 container instance.
     *
     * @return ContainerInterface The assembled dependency injection container.
     *
     * @throws RuntimeException If container compilation or assembly fails.
     */
    public function create(): ContainerInterface;

    /**
     * Collects and merges all service definitions from modules, properties, and configuration.
     *
     * @return array<string, mixed> Map of service and parameter definitions.
     */
    public function collectDefinitions(): array;
}
