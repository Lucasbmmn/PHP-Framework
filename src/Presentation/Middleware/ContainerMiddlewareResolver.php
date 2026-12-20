<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Exception\LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\MiddlewareInterface;

/**
 * Resolves middleware class names into instances using a PSR-11 dependency injection container.
 */
final readonly class ContainerMiddlewareResolver implements MiddlewareResolverInterface
{
    /**
     * @param ContainerInterface $container PSR-11 container used to instantiate middleware classes.
     */
    public function __construct(
        private ContainerInterface $container,
    ) {}

    #[Override]
    public function resolve(MiddlewareInterface|string $middleware): MiddlewareInterface
    {
        if ($middleware instanceof MiddlewareInterface) {
            return $middleware;
        }

        try {
            $instance = $this->container->get($middleware);
        } catch (ContainerExceptionInterface $e) {
            throw new LogicException(
                "Failed to resolve middleware '$middleware' from container.",
                previous: $e,
            );
        }

        if (!$instance instanceof MiddlewareInterface) {
            throw new LogicException(
                "Service '$middleware' resolved from container must implement " . MiddlewareInterface::class . '.',
            );
        }

        return $instance;
    }
}
