<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Cache\Property;

use Lucasbmmn\Framework\Infrastructure\Cache\Property\FileCacheProperties;
use PHPUnit\Framework\TestCase;

final class FileCachePropertiesTest extends TestCase
{
    public function testGetters(): void
    {
        $props = new FileCacheProperties(
            directory: '/tmp/cache',
            defaultLifetime: 7200,
            namespace: 'custom_ns',
        );

        self::assertSame('/tmp/cache', $props->getDirectory());
        self::assertSame(7200, $props->getDefaultLifetime());
        self::assertSame('custom_ns', $props->getNamespace());
    }

    public function testDefaultValues(): void
    {
        $props = new FileCacheProperties();

        self::assertSame('var/cache/app', $props->getDirectory());
        self::assertSame(3600, $props->getDefaultLifetime());
        self::assertSame('', $props->getNamespace());
    }
}
