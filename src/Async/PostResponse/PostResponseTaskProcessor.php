<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Async\PostResponse;

use Lucasbmmn\Framework\Async\BackgroundTaskRunnerInterface;
use Override;

/**
 * Executes queued background tasks after HTTP response emission.
 *
 * Ensures script execution time limits are lifted so that deferred operations
 * can complete without timeout interruptions.
 */
final readonly class PostResponseTaskProcessor implements PostResponseTaskProcessorInterface
{
    /**
     * @param BackgroundTaskRunnerInterface $backgroundTaskRunner Task runner managing queued operations.
     */
    public function __construct(
        private BackgroundTaskRunnerInterface $backgroundTaskRunner,
    ) {}

    #[Override]
    public function process(): void
    {
        // Remove script execution time limits to allow long-running background tasks to complete
        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }
        $this->backgroundTaskRunner->runTasks();
    }
}
