<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Property;

use Lucasbmmn\Framework\Infrastructure\Logging\Enum\LogFormatEnum;
use Lucasbmmn\Framework\Property\Attribute\Property;
use Monolog\Level;

/**
 * Configuration properties for application logging.
 */
#[Property('logger')]
final readonly class LoggerProperties
{
    /**
     * @param bool          $enabled  Whether application logging is enabled.
     * @param string        $name     Logger channel name.
     * @param string        $path     Destination log file path.
     * @param Level         $level    Minimum log level to record.
     * @param LogFormatEnum $format   Record formatting style (JSON or plain text).
     * @param int           $maxFiles Maximum number of rotated daily files to keep (0 for standard unrotated stream).
     */
    public function __construct(
        private bool $enabled = true,
        private string $name = 'app',
        private string $path = 'var/log/app.log',
        private Level $level = Level::Debug,
        private LogFormatEnum $format = LogFormatEnum::JSON,
        private int $maxFiles = 0,
    ) {}

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getLevel(): Level
    {
        return $this->level;
    }

    public function getFormat(): LogFormatEnum
    {
        return $this->format;
    }

    public function getMaxFiles(): int
    {
        return $this->maxFiles;
    }
}
