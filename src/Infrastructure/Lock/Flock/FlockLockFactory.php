<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Lock\Flock;

use Lucasbmmn\Framework\Infrastructure\Lock\LockFactoryInterface;
use Lucasbmmn\Framework\Infrastructure\Lock\LockInterface;
use Lucasbmmn\Framework\Infrastructure\Lock\Property\FlockLockProperties;
use Lucasbmmn\Framework\Util\Path;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Factory for creating FlockLock instances configured with base paths and logger.
 */
final readonly class FlockLockFactory implements LockFactoryInterface
{
    private string $directory;

    /**
     * @param FlockLockProperties $properties Configuration properties for file locks.
     * @param LoggerInterface     $logger     PSR-3 logger instance.
     * @param string|null         $baseDir    Base application directory path.
     */
    public function __construct(
        private FlockLockProperties $properties,
        private LoggerInterface $logger,
        ?string $baseDir = null,
    ) {
        $base = $baseDir ?? dirname(__DIR__, 4);
        $this->directory = Path::resolve($base, $this->properties->getDirectory());
    }

    #[Override]
    public function createLock(string $resource, ?bool $autoRelease = null): LockInterface
    {
        return new FlockLock(
            resource: $resource,
            directory: $this->directory,
            logger: $this->logger,
            autoRelease: $autoRelease ?? $this->properties->isAutoRelease(),
        );
    }
}
