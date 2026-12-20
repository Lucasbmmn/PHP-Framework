<?php

declare(strict_types=1);

namespace Tests\Unit\Async;

use DateTimeZone;
use DI\ContainerBuilder;
use Lucasbmmn\Framework\Async\BackgroundTaskRunner;
use Lucasbmmn\Framework\Async\BackgroundTaskRunnerInterface;
use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessor;
use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessorInterface;
use Lucasbmmn\Framework\Infrastructure\Clock\SystemClock;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class AsyncContainerTest extends TestCase
{
    public function testAsyncContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Async/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            LoggerInterface::class => new NullLogger(),
            ClockInterface::class => new SystemClock(new DateTimeZone('UTC')),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $runner = $container->get(BackgroundTaskRunnerInterface::class);
        self::assertInstanceOf(BackgroundTaskRunner::class, $runner);

        $processor = $container->get(PostResponseTaskProcessorInterface::class);
        self::assertInstanceOf(PostResponseTaskProcessor::class, $processor);
    }
}
