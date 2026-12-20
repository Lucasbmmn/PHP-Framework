<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Infrastructure\Lock\Flock\FlockLockFactory;
use Lucasbmmn\Framework\Infrastructure\Lock\LockFactoryInterface;

use function DI\autowire;

return [
    LockFactoryInterface::class => autowire(FlockLockFactory::class),
];
