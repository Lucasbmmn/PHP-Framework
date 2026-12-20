<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Clock;

use DI\ContainerBuilder;
use Lucasbmmn\Framework\Infrastructure\Clock\Property\ClockProperties;
use Lucasbmmn\Framework\Infrastructure\Clock\SystemClock;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;

final class ClockContainerTest extends TestCase
{
    public function testClockContainerDefinitionsWithExplicitProperties(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Clock/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->useAutowiring(true);
        $builder->addDefinitions([
            ClockProperties::class => new ClockProperties('Europe/London'),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $clock = $container->get(ClockInterface::class);
        self::assertInstanceOf(SystemClock::class, $clock);
        self::assertSame('Europe/London', $clock->getTimezone()->getName());
    }

    public function testClockContainerDefinitionsWithDefaults(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Clock/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->useAutowiring(true);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $clock = $container->get(ClockInterface::class);
        self::assertInstanceOf(SystemClock::class, $clock);
        self::assertSame('UTC', $clock->getTimezone()->getName());
    }
}
