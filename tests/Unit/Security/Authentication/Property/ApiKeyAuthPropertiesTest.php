<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authentication\Property;

use Lucasbmmn\Framework\Security\Authentication\Property\ApiKeyAuthProperties;
use PHPUnit\Framework\TestCase;

final class ApiKeyAuthPropertiesTest extends TestCase
{
    public function testDefaultHeaderName(): void
    {
        $props = new ApiKeyAuthProperties();
        self::assertSame('X-API-Key', $props->getHeaderName());
        self::assertFalse($props->isEnabled());
    }

    public function testCustomHeaderName(): void
    {
        $props = new ApiKeyAuthProperties('X-Custom-Auth-Header', true);
        self::assertSame('X-Custom-Auth-Header', $props->getHeaderName());
        self::assertTrue($props->isEnabled());
    }
}
