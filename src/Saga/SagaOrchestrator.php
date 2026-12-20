<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Saga;

use Lucasbmmn\Framework\Saga\Exception\SagaException;
use Lucasbmmn\Framework\Saga\Step\CompensatableSagaStepInterface;
use Lucasbmmn\Framework\Saga\Step\SagaStepInterface;
use Override;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Orchestrates linear Saga execution, rolling back completed steps in LIFO order if an exception occurs.
 *
 * @template TContext of SagaContextInterface
 *
 * @implements SagaOrchestratorInterface<TContext>
 */
final readonly class SagaOrchestrator implements SagaOrchestratorInterface
{
    /**
     * @param LoggerInterface $logger Logger for tracking step execution progress, durations, and compensations.
     */
    public function __construct(
        private LoggerInterface $logger,
    ) {}

    #[Override]
    public function execute(array $steps, SagaContextInterface $initialContext): SagaContextInterface
    {
        $context = $initialContext;
        $totalSteps = count($steps);

        $this->logger->info('Starting Saga execution', [
            'total_steps' => $totalSteps,
            'context' => $initialContext::class,
        ]);

        /** @var list<SagaStepInterface<TContext>> $completedSteps */
        $completedSteps = [];
        $currentExecutingStep = null;

        try {
            foreach ($steps as $index => $step) {
                $currentExecutingStep = $step;
                $stepName = $step::class;
                $stepNumber = $index + 1;
                $startTime = microtime(true);

                $this->logger->debug('Executing Saga step', [
                    'step_number' => $stepNumber,
                    'total_steps' => $totalSteps,
                    'step' => $stepName,
                ]);

                $context = $step->execute($context);
                array_unshift($completedSteps, $step);

                $durationMs = round((microtime(true) - $startTime) * 1000, 2);
                $this->logger->debug('Completed Saga step', [
                    'step_number' => $stepNumber,
                    'total_steps' => $totalSteps,
                    'step' => $stepName,
                    'duration_ms' => $durationMs,
                ]);
            }

            $this->logger->info('Saga execution completed successfully', [
                'total_steps' => $totalSteps,
                'context' => $initialContext::class,
            ]);
        } catch (Throwable $exception) {
            $failedStepName = $currentExecutingStep !== null ? $currentExecutingStep::class : 'Initial Step';
            $this->logger->warning('Saga step failed, initiating rollback compensation', [
                'failed_step' => $failedStepName,
                'exception' => $exception,
            ]);

            // Run compensations for all finished steps in reverse order (LIFO)
            foreach ($completedSteps as $completedStep) {
                if ($completedStep instanceof CompensatableSagaStepInterface) {
                    $stepName = $completedStep::class;

                    try {
                        $this->logger->info('Compensating Saga step', [
                            'step' => $stepName,
                        ]);
                        $context = $completedStep->compensate($context);
                    } catch (Throwable $compensationException) {
                        $this->logger->critical('Critical error during Saga compensation', [
                            'step' => $stepName,
                            'exception' => $compensationException,
                        ]);
                    }
                }
            }

            throw new SagaException($exception->getMessage(), $context, previous: $exception);
        }

        return $context;
    }
}
