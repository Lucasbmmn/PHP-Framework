<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Saga\Exception;

use Lucasbmmn\Framework\Saga\SagaContextInterface;
use Override;
use Throwable;

/**
 * Exception thrown when a specific named Saga step fails during execution.
 *
 * @template TContext of SagaContextInterface
 *
 * @extends SagaException<TContext>
 */
class SagaStepExecutionException extends SagaException
{
    /**
     * @param string         $message  Detailed failure message.
     * @param string         $stepName Name of the failed step.
     * @param TContext       $context  Context state at failure time.
     * @param int            $code     Exception code.
     * @param Throwable|null $previous Previous exception in the stack.
     */
    public function __construct(
        string $message,
        private readonly string $stepName,
        SagaContextInterface $context,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            context: $context,
            code: $code,
            previous: $previous,
        );
    }

    public function getStepName(): string
    {
        return $this->stepName;
    }

    /**
     * @return TContext
     */
    #[Override]
    public function getContext(): SagaContextInterface
    {
        /** @var TContext */
        return parent::getContext();
    }
}
