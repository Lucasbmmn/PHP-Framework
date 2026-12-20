<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Http;

use Lucasbmmn\Framework\Infrastructure\Http\Property\HttpClientProperties;
use PHPUnit\Framework\TestCase;

final class HttpClientPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new HttpClientProperties();

        self::assertSame(10, $props->getTimeout());
        self::assertTrue($props->isRetryEnabled());
        self::assertSame(3, $props->getMaxRetries());
        self::assertSame(1000, $props->getRetryDelayMs());
    }

    public function testCustomValues(): void
    {
        $props = new HttpClientProperties(timeout: 15, enableRetry: false, maxRetries: 5, retryDelayMs: 250);

        self::assertSame(15, $props->getTimeout());
        self::assertFalse($props->isRetryEnabled());
        self::assertSame(5, $props->getMaxRetries());
        self::assertSame(250, $props->getRetryDelayMs());
    }
}
