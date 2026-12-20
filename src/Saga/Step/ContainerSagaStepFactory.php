<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Saga\Step;

use Lucasbmmn\Framework\Exception\LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * Instantiates Saga step implementations using the PSR-11 service container.
 */
final readonly class ContainerSagaStepFactory implements SagaStepFactoryInterface
{
    /**
     * @param ContainerInterface $container PSR-11 dependency injection container.
     */
    public function __construct(
        private ContainerInterface $container,
    ) {}

    #[Override]
    public function create(string $stepClass): SagaStepInterface
    {
        try {
            $step = $this->container->get($stepClass);
        } catch (ContainerExceptionInterface $e) {
            throw new LogicException(
                "Failed to resolve saga step '$stepClass' from container.",
                previous: $e,
            );
        }

        if (!$step instanceof SagaStepInterface) {
            throw new LogicException(
                "Service '$stepClass' resolved from container must implement " . SagaStepInterface::class . '.',
            );
        }

        return $step;
    }

    #[Override]
    public function createSteps(array $stepClasses): array
    {
        return array_map($this->create(...), $stepClasses);
    }
}
