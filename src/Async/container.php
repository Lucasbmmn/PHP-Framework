<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Async\BackgroundTaskRunner;
use Lucasbmmn\Framework\Async\BackgroundTaskRunnerInterface;
use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessor;
use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessorInterface;

use function DI\autowire;

return [
    BackgroundTaskRunnerInterface::class => autowire(BackgroundTaskRunner::class),
    PostResponseTaskProcessorInterface::class => autowire(PostResponseTaskProcessor::class),
];
