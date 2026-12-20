<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Config;

/**
 * Contract for compiling and returning application configuration definitions.
 */
interface ConfigFactoryInterface
{
    /**
     * Loads and returns application configuration settings.
     *
     * @return array<string, mixed> Key-value configuration array.
     */
    public function create(): array;
}
