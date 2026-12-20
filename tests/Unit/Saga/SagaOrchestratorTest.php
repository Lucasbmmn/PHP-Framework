<?php

declare(strict_types=1);

namespace Tests\Unit\Saga;

use Exception;
use Lucasbmmn\Framework\Saga\Exception\SagaException;
use Lucasbmmn\Framework\Saga\SagaContextInterface;
use Lucasbmmn\Framework\Saga\SagaOrchestrator;
use Lucasbmmn\Framework\Saga\Step\CompensatableSagaStepInterface;
use Lucasbmmn\Framework\Saga\Step\SagaStepInterface;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

final class DummySagaContext implements SagaContextInterface
{
    /** @var list<string> */
    public array $executionTrace = [];

    /** @var list<string> */
    public array $compensationTrace = [];
}

/**
 * @implements SagaStepInterface<DummySagaContext>
 */
final readonly class NonCompensatableStep implements SagaStepInterface
{
    public function __construct(
        private string $name,
    ) {}

    #[Override]
    public function execute(SagaContextInterface $context): SagaContextInterface
    {
        /** @var DummySagaContext $context */
        $context->executionTrace[] = $this->name;

        return $context;
    }
}

/**
 * @implements CompensatableSagaStepInterface<DummySagaContext>
 */
final readonly class TraceableStep implements CompensatableSagaStepInterface
{
    public function __construct(
        private string $name,
        private bool $shouldFailOnExecute = false,
        private bool $shouldFailOnCompensate = false,
    ) {}

    #[Override]
    public function execute(SagaContextInterface $context): SagaContextInterface
    {
        /** @var DummySagaContext $context */
        if ($this->shouldFailOnExecute) {
            throw new Exception("Step $this->name failed intentionally.");
        }
        $context->executionTrace[] = $this->name;

        return $context;
    }

    #[Override]
    public function compensate(SagaContextInterface $context): SagaContextInterface
    {
        /** @var DummySagaContext $context */
        if ($this->shouldFailOnCompensate) {
            throw new RuntimeException("Compensation for $this->name failed.");
        }
        $context->compensationTrace[] = $this->name;

        return $context;
    }
}

final class SagaOrchestratorTest extends TestCase
{
    public function testSuccessfulSagaExecution(): void
    {
        $orchestrator = new SagaOrchestrator(new NullLogger());
        $context = new DummySagaContext();
        $steps = [
            new TraceableStep('Step1'),
            new TraceableStep('Step2'),
            new TraceableStep('Step3'),
        ];

        /** @var DummySagaContext $result */
        $result = $orchestrator->execute($steps, $context);

        self::assertSame(['Step1', 'Step2', 'Step3'], $result->executionTrace);
        self::assertSame([], $result->compensationTrace);
    }

    public function testEmptyStepsReturnsInitialContextDirectly(): void
    {
        $orchestrator = new SagaOrchestrator(new NullLogger());
        $context = new DummySagaContext();

        /** @var DummySagaContext $result */
        $result = $orchestrator->execute([], $context);

        self::assertSame($context, $result);
        self::assertSame([], $result->executionTrace);
        self::assertSame([], $result->compensationTrace);
    }

    public function testFailedSagaTriggersLifoCompensation(): void
    {
        $orchestrator = new SagaOrchestrator(new NullLogger());
        $context = new DummySagaContext();
        $steps = [
            new TraceableStep('Step1'),
            new TraceableStep('Step2'),
            new TraceableStep('Step3', shouldFailOnExecute: true),
        ];

        try {
            $orchestrator->execute($steps, $context);
            self::fail('Expected SagaException was not thrown.');
        } catch (SagaException $e) {
            /** @var DummySagaContext $resultContext */
            $resultContext = $e->getContext();

            self::assertStringContainsString('Step Step3 failed intentionally', $e->getMessage());
            // Step1 and Step2 executed before failure
            self::assertSame(['Step1', 'Step2'], $resultContext->executionTrace);
            // LIFO order compensation: Step2 then Step1
            self::assertSame(['Step2', 'Step1'], $resultContext->compensationTrace);
        }
    }

    public function testCompensationFailureLogsCriticalAndContinuesRemainingCompensations(): void
    {
        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('critical')
            ->with(
                self::stringContains('Critical error during Saga compensation'),
                self::callback(static fn (array $ctx) => isset($ctx['exception'])),
            );

        $orchestrator = new SagaOrchestrator($mockLogger);
        $context = new DummySagaContext();
        $steps = [
            new TraceableStep('Step1'),
            new TraceableStep('Step2', shouldFailOnCompensate: true),
            new TraceableStep('Step3', shouldFailOnExecute: true),
        ];

        try {
            $orchestrator->execute($steps, $context);
            self::fail('Expected SagaException was not thrown.');
        } catch (SagaException $e) {
            /** @var DummySagaContext $resultContext */
            $resultContext = $e->getContext();

            // Step2 failed during compensate, but Step1 compensation should still have executed!
            self::assertSame(['Step1'], $resultContext->compensationTrace);
        }
    }

    public function testNonCompensatableStepsAreSkippedDuringRollback(): void
    {
        $orchestrator = new SagaOrchestrator(new NullLogger());
        $context = new DummySagaContext();
        $steps = [
            new TraceableStep('CompensatableStep1'),
            new NonCompensatableStep('NotificationStep2'),
            new TraceableStep('CompensatableStep3', shouldFailOnExecute: true),
        ];

        try {
            $orchestrator->execute($steps, $context);
            self::fail('Expected SagaException was not thrown.');
        } catch (SagaException $e) {
            /** @var DummySagaContext $resultContext */
            $resultContext = $e->getContext();

            // Both step 1 and step 2 ran
            self::assertSame(['CompensatableStep1', 'NotificationStep2'], $resultContext->executionTrace);
            // Only step 1 was compensatable, step 2 was skipped cleanly
            self::assertSame(['CompensatableStep1'], $resultContext->compensationTrace);
        }
    }
}
