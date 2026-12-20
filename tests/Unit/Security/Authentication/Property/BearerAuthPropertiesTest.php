<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authentication\Property;

use Lucasbmmn\Framework\Security\Authentication\Property\BearerAuthProperties;
use PHPUnit\Framework\TestCase;

final class BearerAuthPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new BearerAuthProperties();
        self::assertFalse($props->isEnabled());
    }

    public function testEnabled(): void
    {
        $props = new BearerAuthProperties(enabled: true);
        self::assertTrue($props->isEnabled());
    }
}
