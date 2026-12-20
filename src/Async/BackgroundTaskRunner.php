<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Async;

use Lucasbmmn\Framework\Async\Model\AsyncJob;
use Override;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * In-memory background task runner.
 *
 * Queues executable closures during request handling and processes them sequentially
 * after the HTTP response has been emitted, logging execution status and timing.
 */
final class BackgroundTaskRunner implements BackgroundTaskRunnerInterface
{
    /** @var list<array{job: AsyncJob, task: callable}> */
    private array $tasks = [];

    /**
     * @param LoggerInterface $logger PSR-3 logger for tracking task execution.
     * @param ClockInterface  $clock  PSR-20 clock for job timestamping.
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly ClockInterface $clock,
    ) {}

    #[Override]
    public function dispatch(callable $task): AsyncJob
    {
        $asyncJob = new AsyncJob(
            $this->generateJobId(),
            $this->clock->now(),
        );

        $this->tasks[] = [
            'job' => $asyncJob,
            'task' => $task,
        ];

        $this->logger->debug('Registered background task', [
            'job_id' => $asyncJob->getJobId(),
            'total_pending_tasks' => count($this->tasks),
        ]);

        return $asyncJob;
    }

    #[Override]
    public function runTasks(): void
    {
        if ($this->hasTasks()) {
            $this->logger->debug('Executing queued background tasks', [
                'count' => count($this->tasks),
            ]);

            while (($item = array_shift($this->tasks)) !== null) {
                $asyncJob = $item['job'];
                $task = $item['task'];
                $startTime = microtime(true);

                $this->logger->debug('Starting background task execution', [
                    'job_id' => $asyncJob->getJobId(),
                ]);

                try {
                    $task();
                    $durationMs = round((microtime(true) - $startTime) * 1000, 2);
                    $this->logger->info('Completed background task execution', [
                        'job_id' => $asyncJob->getJobId(),
                        'duration_ms' => $durationMs,
                    ]);
                } catch (Throwable $e) {
                    $durationMs = round((microtime(true) - $startTime) * 1000, 2);
                    $this->logger->error('Error executing background task', [
                        'job_id' => $asyncJob->getJobId(),
                        'duration_ms' => $durationMs,
                        'exception' => $e,
                    ]);
                }
            }

            $this->logger->debug('All background tasks completed');
        }
    }

    #[Override]
    public function hasTasks(): bool
    {
        return $this->tasks !== [];
    }

    /**
     * Generates a unique identifier for a new background job.
     *
     * @return string Unique job ID prefixed with 'job_'.
     */
    private function generateJobId(): string
    {
        try {
            return 'job_' . bin2hex(random_bytes(8));
        } catch (Throwable) {
            // Fall back to pseudo-random generator if CSPRNG is unavailable in current runtime
            return 'job_' . sprintf('%08x%08x', mt_rand(), mt_rand());
        }
    }
}
