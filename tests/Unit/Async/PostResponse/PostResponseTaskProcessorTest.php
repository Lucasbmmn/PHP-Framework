<?php

declare(strict_types=1);

namespace Tests\Unit\Async\PostResponse;

use Lucasbmmn\Framework\Async\BackgroundTaskRunnerInterface;
use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessor;
use PHPUnit\Framework\TestCase;

final class PostResponseTaskProcessorTest extends TestCase
{
    public function testProcessExecutesRunTasksOnRunner(): void
    {
        $mockRunner = $this->createMock(BackgroundTaskRunnerInterface::class);
        $mockRunner->expects(self::once())
            ->method('runTasks');

        $processor = new PostResponseTaskProcessor($mockRunner);
        $processor->process();
    }
}
