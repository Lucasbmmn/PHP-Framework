<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Async {
    use Exception;

    function random_bytes(int $length): string
    {
        if (($GLOBALS['fail_random_bytes_in_async_test'] ?? false) === true) {
            throw new Exception('Simulated random_bytes failure in BackgroundTaskRunner');
        }

        return random_bytes($length);
    }
}

namespace Tests\Unit\Async {
    use DateTimeImmutable;
    use DateTimeZone;
    use Lucasbmmn\Framework\Async\BackgroundTaskRunner;
    use Lucasbmmn\Framework\Infrastructure\Clock\SystemClock;
    use Override;
    use PHPUnit\Framework\TestCase;
    use Psr\Clock\ClockInterface;
    use Psr\Log\LoggerInterface;
    use RuntimeException;

    class BackgroundTaskRunnerTest extends TestCase
    {
        private LoggerInterface $logger;
        private ClockInterface $clock;
        private BackgroundTaskRunner $runner;

        #[Override]
        protected function setUp(): void
        {
            $GLOBALS['fail_random_bytes_in_async_test'] = false;
            $this->logger = self::createStub(LoggerInterface::class);
            $this->clock = new SystemClock(new DateTimeZone('UTC'));
            $this->runner = new BackgroundTaskRunner($this->logger, $this->clock);
        }

        #[Override]
        protected function tearDown(): void
        {
            $GLOBALS['fail_random_bytes_in_async_test'] = false;
        }

        public function testInitialStateHasNoTasks(): void
        {
            self::assertFalse($this->runner->hasTasks());
        }

        public function testDispatchRegistersTaskAndReturnsAsyncJob(): void
        {
            $executed = false;
            $job = $this->runner->dispatch(static function () use (&$executed): void {
                $executed = true;
            });

            self::assertTrue($this->runner->hasTasks());
            self::assertMatchesRegularExpression('/^job_[a-f0-9]{16}$/', $job->getJobId());
            self::assertFalse($executed);
        }

        public function testDispatchUsesInjectedClockForJobCreatedAt(): void
        {
            $fixedTime = new DateTimeImmutable('2026-08-25 12:00:00');
            $mockClock = $this->createMock(ClockInterface::class);
            $mockClock->expects(self::once())
                ->method('now')
                ->willReturn($fixedTime);

            $runner = new BackgroundTaskRunner($this->logger, $mockClock);
            $job = $runner->dispatch(static function (): void {});

            self::assertSame($fixedTime, $job->getCreatedAt());
        }

        public function testDispatchFallbackJobIdGenerationWhenRandomBytesFails(): void
        {
            $GLOBALS['fail_random_bytes_in_async_test'] = true;

            $job = $this->runner->dispatch(static function (): void {});

            self::assertTrue($this->runner->hasTasks());
            self::assertMatchesRegularExpression('/^job_[a-f0-9]{16}$/', $job->getJobId());
        }

        public function testRunTasksExecutesQueuedTasksInFIFOOrder(): void
        {
            $executionOrder = [];

            $this->runner->dispatch(static function () use (&$executionOrder): void {
                $executionOrder[] = 'task_1';
            });

            $this->runner->dispatch(static function () use (&$executionOrder): void {
                $executionOrder[] = 'task_2';
            });

            $this->runner->dispatch(static function () use (&$executionOrder): void {
                $executionOrder[] = 'task_3';
            });

            $this->runner->runTasks();

            self::assertSame(['task_1', 'task_2', 'task_3'], $executionOrder);
            self::assertFalse($this->runner->hasTasks());
        }

        public function testRunTasksCatchesExceptionAndContinuesRemainingTasks(): void
        {
            $executionLog = [];
            $mockLogger = $this->createMock(LoggerInterface::class);

            $mockLogger->expects(self::atLeastOnce())
                ->method('error')
                ->with(
                    self::stringContains('Error executing background task'),
                    self::callback(static fn (array $context) => isset($context['job_id'], $context['exception']) && ($context['exception'] instanceof RuntimeException || $context['exception'] === RuntimeException::class)),
                );

            $runner = new BackgroundTaskRunner($mockLogger, $this->clock);

            $runner->dispatch(static function () use (&$executionLog): void {
                $executionLog[] = 'step_1';

                throw new RuntimeException('Simulated task failure');
            });

            $runner->dispatch(static function () use (&$executionLog): void {
                $executionLog[] = 'step_2';
            });

            $runner->runTasks();

            self::assertSame(['step_1', 'step_2'], $executionLog);
            self::assertFalse($runner->hasTasks());
        }

        public function testRunTasksWhenEmptyDoesNothing(): void
        {
            $mockLogger = $this->createMock(LoggerInterface::class);
            $mockLogger->expects(self::never())->method('info');

            $runner = new BackgroundTaskRunner($mockLogger, $this->clock);
            $runner->runTasks();

            self::assertFalse($runner->hasTasks());
        }
    }
}
