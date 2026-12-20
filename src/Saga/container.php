<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Saga\SagaOrchestrator;
use Lucasbmmn\Framework\Saga\SagaOrchestratorInterface;
use Lucasbmmn\Framework\Saga\Step\ContainerSagaStepFactory;
use Lucasbmmn\Framework\Saga\Step\SagaStepFactoryInterface;

use function DI\autowire;

return [
    SagaOrchestratorInterface::class => autowire(SagaOrchestrator::class),
    SagaStepFactoryInterface::class => autowire(ContainerSagaStepFactory::class),
];
