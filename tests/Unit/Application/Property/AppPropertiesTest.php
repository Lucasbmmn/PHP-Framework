<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Property;

use Lucasbmmn\Framework\Application\Property\AppProperties;
use Lucasbmmn\Framework\Infrastructure\Config\Enum\EnvironmentEnum;
use PHPUnit\Framework\TestCase;

final class AppPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new AppProperties();

        self::assertSame(EnvironmentEnum::PRODUCTION, $props->getEnv());
        self::assertFalse($props->isDebug());
        self::assertSame('var/cache', $props->getCacheDir());
        self::assertSame('src', $props->getSrcDir());
    }

    public function testCustomValues(): void
    {
        $props = new AppProperties(
            env: EnvironmentEnum::DEVELOPMENT,
            debug: true,
            cacheDir: '/custom/cache/dir',
            srcDir: 'app/src',
        );

        self::assertSame(EnvironmentEnum::DEVELOPMENT, $props->getEnv());
        self::assertTrue($props->isDebug());
        self::assertSame('/custom/cache/dir', $props->getCacheDir());
        self::assertSame('app/src', $props->getSrcDir());
    }
}
