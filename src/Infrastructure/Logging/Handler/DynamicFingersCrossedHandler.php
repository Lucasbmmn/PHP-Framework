<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Handler;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProviderInterface;
use Monolog\Formatter\FormatterInterface;
use Monolog\Handler\FingersCrossedHandler;
use Monolog\Handler\HandlerInterface;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Override;
use Psr\Log\LogLevel;
use UnhandledMatchError;
use ValueError;

/**
 * Monolog FingersCrossedHandler that creates per-request error dump files named with the request ID and timestamp.
 */
final class DynamicFingersCrossedHandler extends FingersCrossedHandler
{
    private string $logDir;
    private Level $level;
    private ?FormatterInterface $customFormatter;
    private RequestIdProviderInterface $requestIdProvider;

    /**
     * @param string                     $logDir            Directory path for saving triggered error dump log files.
     * @param RequestIdProviderInterface $requestIdProvider Request ID provider for unique file naming.
     * @param int|Level|string           $actionLevel       Minimum log level required to trigger buffer dump.
     * @param int|Level|string           $level             Log level threshold for the inner stream handler.
     * @param FormatterInterface|null    $formatter         Custom record formatter.
     * @param int                        $bufferSize        Maximum number of records to buffer (0 for unlimited).
     * @param bool                       $bubble            Whether records should bubble up to parent handlers.
     * @param bool                       $stopBuffering     Whether to stop buffering once the handler has been activated.
     */
    public function __construct(
        string $logDir,
        RequestIdProviderInterface $requestIdProvider,
        int|Level|string $actionLevel = Level::Error,
        int|Level|string $level = Level::Debug,
        ?FormatterInterface $formatter = null,
        int $bufferSize = 0,
        bool $bubble = true,
        bool $stopBuffering = false,
    ) {
        $this->logDir = $logDir;
        $this->requestIdProvider = $requestIdProvider;
        $this->level = self::toMonologLevel($level);
        $this->customFormatter = $formatter;

        parent::__construct(
            fn (?LogRecord $record): HandlerInterface => $this->createStreamHandler(),
            self::toMonologLevel($actionLevel),
            $bufferSize,
            $bubble,
            $stopBuffering,
        );
    }

    #[Override]
    public function reset(): void
    {
        parent::reset();

        $this->handler = fn (?LogRecord $record): HandlerInterface => $this->createStreamHandler();
    }

    /**
     * Converts an integer, string, or Level instance into a Monolog Level enum.
     *
     * Accepts:
     * - An existing {@see Level} enum instance.
     * - A case-insensitive string level name (e.g. 'debug', 'info', or PSR-3 {@see LogLevel} constants).
     * - An integer level code (e.g. 100, 200, 300, etc.).
     *
     * @param int|Level|string $level Integer value, Level enum instance, or string level name.
     *
     * @return Level Mapped Monolog Level enum instance.
     *
     * @throws InvalidArgumentException If the level name or integer value is unrecognized.
     */
    private static function toMonologLevel(int|Level|string $level): Level
    {
        if ($level instanceof Level) {
            return $level;
        }

        if (is_string($level)) {
            try {
                /** @var LogLevel::*|value-of<Level::NAMES> $name */
                $name = $level;

                return Level::fromName($name);
            } catch (UnhandledMatchError $e) {
                throw new InvalidArgumentException(
                    "Invalid log level name '$level'.",
                    previous: $e,
                );
            }
        }

        try {
            /** @var value-of<Level::VALUES> $value */
            $value = $level;

            return Level::fromValue($value);
        } catch (ValueError $e) {
            throw new InvalidArgumentException(
                "Invalid log level value $level.",
                previous: $e,
            );
        }
    }

    /**
     * Creates a new stream handler pointing to a request-specific timestamped log file.
     *
     * @return HandlerInterface Newly instantiated stream handler.
     */
    private function createStreamHandler(): HandlerInterface
    {
        $requestId = $this->requestIdProvider->getRequestId();
        $date = date('Y-m-d-H-i-s');
        $logDir = rtrim($this->logDir, '/\\');
        $fileName = "$logDir/{$date}_$requestId.log";

        $streamHandler = new StreamHandler($fileName, $this->level);
        if ($this->customFormatter !== null) {
            $streamHandler->setFormatter($this->customFormatter);
        }

        return $streamHandler;
    }
}
