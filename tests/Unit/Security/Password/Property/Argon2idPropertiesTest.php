<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Password\Property;

use Lucasbmmn\Framework\Security\Password\Property\Argon2idProperties;
use PHPUnit\Framework\TestCase;

final class Argon2idPropertiesTest extends TestCase
{
    public function testDefaultProperties(): void
    {
        $props = new Argon2idProperties();

        self::assertSame(65536, $props->getMemoryCost());
        self::assertSame(4, $props->getTimeCost());
        self::assertSame(1, $props->getThreads());
    }

    public function testCustomProperties(): void
    {
        $props = new Argon2idProperties(
            memoryCost: 131072,
            timeCost: 6,
            threads: 2,
        );

        self::assertSame(131072, $props->getMemoryCost());
        self::assertSame(6, $props->getTimeCost());
        self::assertSame(2, $props->getThreads());
    }
}
