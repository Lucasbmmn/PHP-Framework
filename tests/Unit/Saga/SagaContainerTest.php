<?php

declare(strict_types=1);

namespace Tests\Unit\Saga;

use DI\ContainerBuilder;
use Lucasbmmn\Framework\Saga\SagaOrchestrator;
use Lucasbmmn\Framework\Saga\SagaOrchestratorInterface;
use Lucasbmmn\Framework\Saga\Step\ContainerSagaStepFactory;
use Lucasbmmn\Framework\Saga\Step\SagaStepFactoryInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class SagaContainerTest extends TestCase
{
    public function testSagaContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Saga/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $orchestrator = $container->get(SagaOrchestratorInterface::class);
        self::assertInstanceOf(SagaOrchestrator::class, $orchestrator);

        $stepFactory = $container->get(SagaStepFactoryInterface::class);
        self::assertInstanceOf(ContainerSagaStepFactory::class, $stepFactory);
    }
}
