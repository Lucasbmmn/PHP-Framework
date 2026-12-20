<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Property;

use Lucasbmmn\Framework\Security\Property\SecurityProperties;
use PHPUnit\Framework\TestCase;

final class SecurityPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new SecurityProperties();

        self::assertTrue($props->isDefaultRequired());
        self::assertSame([], $props->getWhitelist());
        self::assertSame([], $props->getBlacklist());
        self::assertNull($props->getRedirectUrl());
    }

    public function testCustomValues(): void
    {
        $props = new SecurityProperties(
            defaultRequired: false,
            whitelist: ['/api/public', '/health'],
            blacklist: ['/admin/secret'],
            redirectUrl: '/login',
        );

        self::assertFalse($props->isDefaultRequired());
        self::assertSame(['/api/public', '/health'], $props->getWhitelist());
        self::assertSame(['/admin/secret'], $props->getBlacklist());
        self::assertSame('/login', $props->getRedirectUrl());
    }
}
