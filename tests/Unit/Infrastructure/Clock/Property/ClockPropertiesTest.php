<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Clock\Property;

use Lucasbmmn\Framework\Infrastructure\Clock\Property\ClockProperties;
use PHPUnit\Framework\TestCase;

final class ClockPropertiesTest extends TestCase
{
    public function testDefaultTimezone(): void
    {
        $props = new ClockProperties();
        self::assertSame('UTC', $props->getTimezone());
    }

    public function testCustomTimezone(): void
    {
        $props = new ClockProperties('Europe/Paris');
        self::assertSame('Europe/Paris', $props->getTimezone());
    }
}
