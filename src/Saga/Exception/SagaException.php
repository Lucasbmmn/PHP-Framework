<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Saga\Exception;

use Lucasbmmn\Framework\Exception\FrameworkExceptionInterface;
use Lucasbmmn\Framework\Exception\RuntimeException;
use Lucasbmmn\Framework\Saga\SagaContextInterface;
use Throwable;

/**
 * Exception thrown when a Saga workflow fails, retaining the contextual state at the time of failure.
 *
 * @template TContext of SagaContextInterface
 */
class SagaException extends RuntimeException implements FrameworkExceptionInterface
{
    /**
     * @param string         $message  Detailed error message.
     * @param TContext|null  $context  Context state at failure time.
     * @param int            $code     Exception code.
     * @param Throwable|null $previous Previous exception in the stack.
     */
    public function __construct(
        string $message = 'Saga execution failed.',
        private readonly ?SagaContextInterface $context = null,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            message: $message,
            code: $code,
            previous: $previous,
        );
    }

    /**
     * @return TContext|null
     */
    public function getContext(): ?SagaContextInterface
    {
        return $this->context;
    }
}
