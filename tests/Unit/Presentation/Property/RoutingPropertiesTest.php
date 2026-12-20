<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Property;

use Lucasbmmn\Framework\Presentation\Property\RoutingProperties;
use PHPUnit\Framework\TestCase;

final class RoutingPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new RoutingProperties();

        self::assertSame('', $props->getPathPrefix());
    }

    public function testCustomValues(): void
    {
        $props = new RoutingProperties(
            pathPrefix: '/api/v1',
        );

        self::assertSame('/api/v1', $props->getPathPrefix());
    }
}
