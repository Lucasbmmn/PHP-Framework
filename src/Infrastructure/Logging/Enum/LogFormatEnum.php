<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Enum;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;

/**
 * Output format types supported by the logger (JSON or text LineFormatter).
 */
enum LogFormatEnum: string
{
    case JSON = 'json';
    case TEXT = 'text';

    public function isJson(): bool
    {
        return $this === self::JSON;
    }

    public function isText(): bool
    {
        return $this === self::TEXT;
    }

    /**
     * Resolves a case-insensitive format string into an enum case.
     *
     * @param string|null $format Format name ('json', 'text', 'txt').
     *
     * @return self The resolved LogFormatEnum case.
     *
     * @throws InvalidArgumentException If the format is unknown.
     */
    public static function fromString(?string $format): self
    {
        $normalized = strtolower(trim($format ?? ''));

        return match ($normalized) {
            'json' => self::JSON,
            'text', 'txt' => self::TEXT,
            default => throw new InvalidArgumentException(
                "Unknown log format '$format'. Supported formats: json, text.",
            ),
        };
    }
}
