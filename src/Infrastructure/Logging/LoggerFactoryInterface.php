<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging;

use Psr\Log\LoggerInterface;

/**
 * Factory contract for creating configured PSR-3 logger instances.
 */
interface LoggerFactoryInterface
{
    /**
     * Creates and configures a PSR-3 LoggerInterface instance.
     *
     * @return LoggerInterface Configured logger instance.
     */
    public function createLogger(): LoggerInterface;
}
