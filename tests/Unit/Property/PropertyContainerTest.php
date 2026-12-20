<?php

declare(strict_types=1);

namespace Tests\Unit\Property;

use DI\ContainerBuilder;
use Lucasbmmn\Framework\Property\PropertyHydrator;
use Lucasbmmn\Framework\Property\PropertyHydratorInterface;
use Lucasbmmn\Framework\Property\PropertyScanner;
use Lucasbmmn\Framework\Property\PropertyScannerInterface;
use PHPUnit\Framework\TestCase;

final class PropertyContainerTest extends TestCase
{
    public function testPropertyContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Property/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->useAutowiring(true);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        self::assertTrue($container->has(PropertyHydratorInterface::class));
        self::assertInstanceOf(PropertyHydrator::class, $container->get(PropertyHydratorInterface::class));

        self::assertTrue($container->has(PropertyScannerInterface::class));
        self::assertInstanceOf(PropertyScanner::class, $container->get(PropertyScannerInterface::class));
    }
}
