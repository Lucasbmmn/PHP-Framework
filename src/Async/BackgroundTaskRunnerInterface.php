<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Async;

use Lucasbmmn\Framework\Async\Model\AsyncJob;

/**
 * Contract for dispatching and running deferred background tasks.
 *
 * Queues task callables during the request lifecycle to be processed
 * asynchronously after response emission.
 */
interface BackgroundTaskRunnerInterface
{
    /**
     * Queues a task callable to be executed asynchronously after the HTTP response has been emitted.
     *
     * @param callable $task Executable callback to run in the background.
     *
     * @return AsyncJob Value object representing the scheduled background job.
     */
    public function dispatch(callable $task): AsyncJob;

    /**
     * Runs all queued background tasks sequentially.
     */
    public function runTasks(): void;

    /**
     * Checks if there are any queued background tasks pending execution.
     *
     * @return bool True if there are pending background tasks, false otherwise.
     */
    public function hasTasks(): bool;
}
