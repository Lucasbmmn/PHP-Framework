<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Saga\Step;

use Lucasbmmn\Framework\Saga\SagaContextInterface;
use Throwable;

/**
 * Contract representing an atomic step within a distributed Saga transaction.
 *
 * @template TContext of SagaContextInterface
 */
interface SagaStepInterface
{
    /**
     * Executes the business logic for this step.
     *
     * @param TContext $context The current state of the Saga.
     *
     * @return TContext The new state of the Saga after execution.
     *
     * @throws Throwable If the step fails, throw an exception to trigger compensation.
     */
    public function execute(SagaContextInterface $context): SagaContextInterface;
}
