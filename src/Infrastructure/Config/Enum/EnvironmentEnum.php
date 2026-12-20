<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Config\Enum;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;

/**
 * Standard runtime environment types supported by the framework.
 */
enum EnvironmentEnum: string
{
    case DEVELOPMENT = 'development';
    case STAGING = 'staging';
    case TESTING = 'testing';
    case PRODUCTION = 'production';

    public function isDevelopment(): bool
    {
        return $this === self::DEVELOPMENT;
    }

    public function isStaging(): bool
    {
        return $this === self::STAGING;
    }

    public function isTesting(): bool
    {
        return $this === self::TESTING;
    }

    public function isProduction(): bool
    {
        return $this === self::PRODUCTION;
    }

    /**
     * Resolves a case-insensitive environment string to an enum case.
     *
     * @param string|null $env Raw environment name or abbreviation.
     *
     * @return self The matched EnvironmentEnum case.
     *
     * @throws InvalidArgumentException If the environment name is invalid or unknown.
     */
    public static function fromString(?string $env): self
    {
        $normalized = strtolower(trim($env ?? ''));

        return match ($normalized) {
            'dev', 'development' => self::DEVELOPMENT,
            'stage', 'staging' => self::STAGING,
            'test', 'testing' => self::TESTING,
            'prod', 'production' => self::PRODUCTION,
            default => throw new InvalidArgumentException(
                "Unknown environment '$env'. Supported values: development (dev), staging (stage), testing (test), production (prod).",
            ),
        };
    }
}
