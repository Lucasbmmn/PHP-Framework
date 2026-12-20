<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Logging;

use Lucasbmmn\Framework\Infrastructure\Logging\Property\FingersCrossedProperties;
use Monolog\Level;
use PHPUnit\Framework\TestCase;

final class FingersCrossedPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new FingersCrossedProperties();

        self::assertFalse($props->isEnabled());
        self::assertSame(Level::Error, $props->getActionLevel());
        self::assertSame('var/log/errors', $props->getDir());
    }

    public function testCustomValues(): void
    {
        $props = new FingersCrossedProperties(
            enabled: true,
            actionLevel: Level::Critical,
            dir: 'var/fc_logs',
        );

        self::assertTrue($props->isEnabled());
        self::assertSame(Level::Critical, $props->getActionLevel());
        self::assertSame('var/fc_logs', $props->getDir());
    }
}
