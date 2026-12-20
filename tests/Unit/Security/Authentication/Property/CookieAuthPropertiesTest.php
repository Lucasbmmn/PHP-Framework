<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authentication\Property;

use Lucasbmmn\Framework\Security\Authentication\Property\CookieAuthProperties;
use PHPUnit\Framework\TestCase;

final class CookieAuthPropertiesTest extends TestCase
{
    public function testDefaultName(): void
    {
        $props = new CookieAuthProperties();
        self::assertSame('access_token', $props->getName());
        self::assertFalse($props->isEnabled());
    }

    public function testCustomName(): void
    {
        $props = new CookieAuthProperties('custom_session', true);
        self::assertSame('custom_session', $props->getName());
        self::assertTrue($props->isEnabled());
    }
}
