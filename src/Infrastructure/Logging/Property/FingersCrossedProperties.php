<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;
use Monolog\Level;

/**
 * Configuration properties for FingersCrossed error buffering and log dumps.
 */
#[Property('logger.fingers_crossed')]
final readonly class FingersCrossedProperties
{
    /**
     * @param bool   $enabled     Whether fingers-crossed error buffering is enabled.
     * @param Level  $actionLevel Minimum log level triggering buffer dump to disk.
     * @param string $dir         Relative or absolute directory path for storing error dump logs.
     */
    public function __construct(
        private bool $enabled = false,
        private Level $actionLevel = Level::Error,
        private string $dir = 'var/log/errors',
    ) {}

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getActionLevel(): Level
    {
        return $this->actionLevel;
    }

    public function getDir(): string
    {
        return $this->dir;
    }
}
