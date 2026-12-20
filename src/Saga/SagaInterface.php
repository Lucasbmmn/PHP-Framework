<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Saga;

/**
 * Contract representing an orchestrated multi-step Saga workflow.
 *
 * @template TContext of SagaContextInterface
 */
interface SagaInterface
{
    /**
     * Executes the Saga workflow with the provided context.
     *
     * @param TContext $context Initial Saga context.
     *
     * @return TContext Final Saga context after execution.
     */
    public function run(SagaContextInterface $context): SagaContextInterface;
}
