<?php

declare(strict_types=1);

namespace Tests\Unit\Property\Attribute;

use Attribute;
use Lucasbmmn\Framework\Property\Attribute\Property;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class PropertyTest extends TestCase
{
    public function testPropertyAttributeInstantiation(): void
    {
        $property = new Property('services.stripe');
        self::assertSame('services.stripe', $property->getPath());

        $emptyProperty = new Property();
        self::assertNull($emptyProperty->getPath());
    }

    public function testPropertyAttributeTargetFlags(): void
    {
        $reflection = new ReflectionClass(Property::class);
        $attributes = $reflection->getAttributes(Attribute::class);

        self::assertNotSame([], $attributes);

        /** @var Attribute $attributeInstance */
        $attributeInstance = $attributes[0]->newInstance();
        $expectedFlags = Attribute::TARGET_CLASS | Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY;

        self::assertSame($expectedFlags, $attributeInstance->flags);
    }
}
