<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Lock\Property;

use Lucasbmmn\Framework\Infrastructure\Lock\Property\FlockLockProperties;
use PHPUnit\Framework\TestCase;

final class FlockLockPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $properties = new FlockLockProperties();

        self::assertSame('var/lock', $properties->getDirectory());
        self::assertTrue($properties->isAutoRelease());
    }

    public function testCustomValues(): void
    {
        $properties = new FlockLockProperties(
            directory: '/custom/locks',
            autoRelease: false,
        );

        self::assertSame('/custom/locks', $properties->getDirectory());
        self::assertFalse($properties->isAutoRelease());
    }
}
