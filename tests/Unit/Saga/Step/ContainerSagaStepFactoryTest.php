<?php

declare(strict_types=1);

namespace Tests\Unit\Saga\Step;

use Exception;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Saga\SagaContextInterface;
use Lucasbmmn\Framework\Saga\Step\ContainerSagaStepFactory;
use Lucasbmmn\Framework\Saga\Step\SagaStepInterface;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use stdClass;

/**
 * @implements SagaStepInterface<SagaContextInterface>
 */
final class DummyStepA implements SagaStepInterface
{
    #[Override]
    public function execute(SagaContextInterface $context): SagaContextInterface
    {
        return $context;
    }
}

/**
 * @implements SagaStepInterface<SagaContextInterface>
 */
final class DummyStepB implements SagaStepInterface
{
    #[Override]
    public function execute(SagaContextInterface $context): SagaContextInterface
    {
        return $context;
    }
}

final class ContainerSagaStepFactoryTest extends TestCase
{
    public function testCreateInstantiatesStepFromContainer(): void
    {
        $stepInstance = new DummyStepA();
        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('get')
            ->with(DummyStepA::class)
            ->willReturn($stepInstance);

        $factory = new ContainerSagaStepFactory($container);
        $result = $factory->create(DummyStepA::class);

        self::assertSame($stepInstance, $result);
    }

    public function testCreateStepsInstantiatesAllStepsInOrder(): void
    {
        $stepA = new DummyStepA();
        $stepB = new DummyStepB();

        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::exactly(2))
            ->method('get')
            ->willReturnMap([
                [DummyStepA::class, $stepA],
                [DummyStepB::class, $stepB],
            ]);

        $factory = new ContainerSagaStepFactory($container);
        $results = $factory->createSteps([DummyStepA::class, DummyStepB::class]);

        self::assertCount(2, $results);
        self::assertSame($stepA, $results[0]);
        self::assertSame($stepB, $results[1]);
    }

    public function testThrowsLogicExceptionWhenContainerFails(): void
    {
        $containerException = new class('Container failure') extends Exception implements ContainerExceptionInterface {};

        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('get')
            ->with('NonExistentStep')
            ->willThrowException($containerException);

        $factory = new ContainerSagaStepFactory($container);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs("Failed to resolve saga step 'NonExistentStep' from container.");

        // @phpstan-ignore argument.type (Testing invalid class-string resolution)
        $factory->create('NonExistentStep');
    }

    public function testThrowsLogicExceptionWhenStepDoesNotImplementInterface(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('get')
            ->with('InvalidStep')
            ->willReturn(new stdClass());

        $factory = new ContainerSagaStepFactory($container);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs("Service 'InvalidStep' resolved from container must implement " . SagaStepInterface::class . '.');

        // @phpstan-ignore argument.type (Testing invalid class-string resolution)
        $factory->create('InvalidStep');
    }
}
