<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Saga\Step;

use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Saga\SagaContextInterface;

/**
 * Factory contract for instantiating SagaStepInterface step instances from class names.
 */
interface SagaStepFactoryInterface
{
    /**
     * Creates a single Saga step instance by its class name.
     *
     * @template TContext of SagaContextInterface
     *
     * @param class-string<SagaStepInterface<TContext>> $stepClass Class name of the step to instantiate.
     *
     * @return SagaStepInterface<TContext> Instantiated step instance.
     *
     * @throws LogicException When the step class cannot be resolved or does not implement SagaStepInterface.
     */
    public function create(string $stepClass): SagaStepInterface;

    /**
     * Creates a list of Saga step instances from their class names.
     *
     * @template TContext of SagaContextInterface
     *
     * @param list<class-string<SagaStepInterface<TContext>>> $stepClasses List of step class names.
     *
     * @return list<SagaStepInterface<TContext>> List of instantiated step instances.
     *
     * @throws LogicException When any step class cannot be resolved or does not implement SagaStepInterface.
     */
    public function createSteps(array $stepClasses): array;
}
