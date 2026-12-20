<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Handler;

use Override;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Catches fatal PHP errors on shutdown and logs them to the emergency log channel,
 * while also intercepting PHP runtime warnings, notices, and uncaught exceptions.
 *
 * Maintains a pre-allocated memory buffer that is released upon fatal error to allow
 * Monolog to format and log Out-Of-Memory exceptions without crashing.
 */
final class FatalShutdownHandler implements FatalShutdownHandlerInterface
{
    /** @phpstan-ignore property.onlyWritten (Pre-allocated memory buffer intentionally released on fatal OOM) */
    private ?string $memoryReserve = null;
    private bool $registered = false;

    /**
     * @param LoggerInterface $logger          PSR-3 logger instance.
     * @param int             $memoryReserveKb Pre-allocated memory reserve size in kilobytes.
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly int $memoryReserveKb = 64,
    ) {}

    #[Override]
    public function register(): void
    {
        if (!$this->registered) {
            $this->registered = true;
            $this->memoryReserve = str_repeat(' ', 1024 * $this->memoryReserveKb);

            register_shutdown_function($this->handle(...));
            set_error_handler($this->handleError(...));
            set_exception_handler($this->handleException(...));
        }
    }

    /**
     * Inspects the last PHP error and logs emergency details if a fatal error occurred.
     */
    public function handle(): void
    {
        // Free pre-allocated memory reserve to guarantee memory for logging during OOM
        $this->memoryReserve = null;

        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
            $this->logger->emergency("Fatal PHP Shutdown: {$error['message']}", [
                'type' => $error['type'],
                'file' => $error['file'],
                'line' => $error['line'],
            ]);
        }
    }

    /**
     * Handles PHP errors, warnings, and notices, logging them with matching severity.
     *
     * @param int    $level   Error severity level constant.
     * @param string $message Error message.
     * @param string $file    File where the error occurred.
     * @param int    $line    Line number where the error occurred.
     *
     * @return false To permit standard PHP internal error handling to proceed.
     */
    public function handleError(int $level, string $message, string $file = '', int $line = 0): false
    {
        if (error_reporting() === 0) {
            return false;
        }

        $logContext = [
            'file' => $file,
            'line' => $line,
            'errno' => $level,
        ];

        match ($level) {
            E_USER_ERROR, E_RECOVERABLE_ERROR => $this->logger->error("PHP Error: $message", $logContext),
            E_WARNING, E_USER_WARNING, E_CORE_WARNING, E_COMPILE_WARNING => $this->logger->warning("PHP Warning: $message", $logContext),
            E_NOTICE, E_USER_NOTICE => $this->logger->notice("PHP Notice: $message", $logContext),
            E_DEPRECATED, E_USER_DEPRECATED => $this->logger->info("PHP Deprecated: $message", $logContext),
            default => $this->logger->warning("PHP Error ($level): $message", $logContext),
        };

        return false;
    }

    /**
     * Handles uncaught throwables outside the HTTP pipeline.
     *
     * @param Throwable $e Uncaught exception.
     */
    public function handleException(Throwable $e): void
    {
        $this->logger->critical("Uncaught Exception: {$e->getMessage()}", [
            'exception' => $e,
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
    }
}
