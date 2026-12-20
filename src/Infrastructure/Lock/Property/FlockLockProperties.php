<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Lock\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for filesystem advisory locks (flock).
 */
#[Property('lock.flock')]
final readonly class FlockLockProperties
{
    /**
     * @param string $directory   Filesystem directory path for storing lock files.
     * @param bool   $autoRelease Whether locks should be released automatically upon object destruction.
     */
    public function __construct(
        private string $directory = 'var/lock',
        private bool $autoRelease = true,
    ) {}

    public function getDirectory(): string
    {
        return $this->directory;
    }

    public function isAutoRelease(): bool
    {
        return $this->autoRelease;
    }
}
