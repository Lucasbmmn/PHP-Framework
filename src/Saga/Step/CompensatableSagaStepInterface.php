<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Saga\Step;

use Lucasbmmn\Framework\Saga\SagaContextInterface;

/**
 * Contract representing an atomic reversible step within a distributed Saga transaction.
 *
 * Steps implementing this interface support compensating actions to undo changes
 * if a subsequent step in the Saga fails.
 *
 * @template TContext of SagaContextInterface
 *
 * @extends SagaStepInterface<TContext>
 */
interface CompensatableSagaStepInterface extends SagaStepInterface
{
    /**
     * Rolls back the actions taken by this step.
     * This is only called if a subsequent step fails.
     *
     * @param TContext $context The current state of the Saga.
     *
     * @return TContext The new state of the Saga after compensation.
     */
    public function compensate(SagaContextInterface $context): SagaContextInterface;
}
