<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Saga;

use Lucasbmmn\Framework\Saga\Exception\SagaException;
use Lucasbmmn\Framework\Saga\Step\SagaStepInterface;

/**
 * Contract for orchestrating the forward execution and reverse compensation of Saga steps.
 *
 * @template TContext of SagaContextInterface
 */
interface SagaOrchestratorInterface
{
    /**
     * Executes the series of steps sequentially, rolling back on failure.
     *
     * @param list<SagaStepInterface<TContext>> $steps          Ordered list of Saga steps to execute.
     * @param TContext                          $initialContext Context passed through each step.
     *
     * @return TContext Final context after all steps succeed.
     *
     * @throws SagaException When any step fails and compensation completes.
     */
    public function execute(array $steps, SagaContextInterface $initialContext): SagaContextInterface;
}
