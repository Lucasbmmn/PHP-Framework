<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Logging;

use Lucasbmmn\Framework\Infrastructure\Logging\Enum\LogFormatEnum;
use Lucasbmmn\Framework\Infrastructure\Logging\Property\LoggerProperties;
use Monolog\Level;
use PHPUnit\Framework\TestCase;

final class LoggerPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new LoggerProperties();

        self::assertTrue($props->isEnabled());
        self::assertSame('app', $props->getName());
        self::assertSame('var/log/app.log', $props->getPath());
        self::assertSame(Level::Debug, $props->getLevel());
        self::assertSame(LogFormatEnum::JSON, $props->getFormat());
        self::assertSame(0, $props->getMaxFiles());
    }

    public function testCustomValues(): void
    {
        $props = new LoggerProperties(
            enabled: true,
            name: 'custom_log',
            path: 'var/logs/custom.log',
            level: Level::Info,
            format: LogFormatEnum::TEXT,
            maxFiles: 14,
        );

        self::assertTrue($props->isEnabled());
        self::assertSame('custom_log', $props->getName());
        self::assertSame('var/logs/custom.log', $props->getPath());
        self::assertSame(Level::Info, $props->getLevel());
        self::assertSame(LogFormatEnum::TEXT, $props->getFormat());
        self::assertSame(14, $props->getMaxFiles());
    }
}
