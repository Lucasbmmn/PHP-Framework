<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Property;

use Lucasbmmn\Framework\Security\Property\CorsProperties;
use PHPUnit\Framework\TestCase;

final class CorsPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $cors = new CorsProperties();

        self::assertSame('', $cors->getAllowOrigin());
        self::assertSame('GET, POST, PUT, DELETE, OPTIONS', $cors->getAllowMethods());
        self::assertSame('Content-Type, Authorization, X-API-Key', $cors->getAllowHeaders());
    }

    public function testCustomValues(): void
    {
        $cors = new CorsProperties(
            allowOrigin: 'https://example.com',
            allowMethods: 'GET, POST, OPTIONS',
            allowHeaders: 'Content-Type, Authorization',
        );

        self::assertSame('https://example.com', $cors->getAllowOrigin());
        self::assertSame('GET, POST, OPTIONS', $cors->getAllowMethods());
        self::assertSame('Content-Type, Authorization', $cors->getAllowHeaders());
    }
}
