<?php

declare(strict_types=1);

namespace Tests\Unit\Saga\Exception;

use Lucasbmmn\Framework\Saga\Exception\SagaException;
use Lucasbmmn\Framework\Saga\Exception\SagaStepExecutionException;
use Lucasbmmn\Framework\Saga\SagaContextInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class StubSagaContext implements SagaContextInterface {}

final class SagaExceptionTest extends TestCase
{
    public function testSagaExceptionDefaults(): void
    {
        $context = new StubSagaContext();
        $previous = new RuntimeException('Original failure');

        $exception = new SagaException(
            message: 'Custom saga error',
            context: $context,
            code: 99,
            previous: $previous,
        );

        self::assertSame('Custom saga error', $exception->getMessage());
        self::assertSame($context, $exception->getContext());
        self::assertSame(99, $exception->getCode());
        self::assertSame($previous, $exception->getPrevious());
    }

    public function testSagaExceptionWithDefaultArguments(): void
    {
        $exception = new SagaException();

        self::assertSame('Saga execution failed.', $exception->getMessage());
        self::assertNull($exception->getContext());
    }

    public function testSagaStepExecutionExceptionProperties(): void
    {
        $context = new StubSagaContext();
        $previous = new RuntimeException('Database failure');

        $exception = new SagaStepExecutionException(
            message: 'Step BankTransfer failed.',
            stepName: 'BankTransferStep',
            context: $context,
            code: 10,
            previous: $previous,
        );

        self::assertSame('Step BankTransfer failed.', $exception->getMessage());
        self::assertSame('BankTransferStep', $exception->getStepName());
        self::assertSame($context, $exception->getContext());
        self::assertSame(10, $exception->getCode());
        self::assertSame($previous, $exception->getPrevious());
    }
}
