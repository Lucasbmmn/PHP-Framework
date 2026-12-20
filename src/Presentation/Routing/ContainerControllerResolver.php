<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Routing;

use Lucasbmmn\Framework\Exception\LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * Resolves controller instances by delegating retrieval to the PSR-11 dependency injection container.
 */
final readonly class ContainerControllerResolver implements ControllerResolverInterface
{
    /**
     * @param ContainerInterface $container PSR-11 dependency injection container.
     */
    public function __construct(
        private ContainerInterface $container,
    ) {}

    #[Override]
    public function resolve(string $controllerClass): object
    {
        try {
            $controller = $this->container->get($controllerClass);
        } catch (ContainerExceptionInterface $e) {
            throw new LogicException(
                "Failed to resolve controller '$controllerClass' from container.",
                previous: $e,
            );
        }

        if (!is_object($controller)) {
            throw new LogicException("Resolved controller '$controllerClass' is not an object.");
        }

        return $controller;
    }
}
