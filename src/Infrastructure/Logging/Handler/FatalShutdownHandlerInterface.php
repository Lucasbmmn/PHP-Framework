<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Handler;

/**
 * Contract for registering fatal PHP shutdown hooks that force emergency logging.
 */
interface FatalShutdownHandlerInterface
{
    /**
     * Registers a PHP shutdown handler that catches fatal errors (OOM, Max Execution Time, E_ERROR)
     * and forces the logger to output emergency details.
     */
    public function register(): void;
}
