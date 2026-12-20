<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Exception\LogicException;
use Psr\Http\Server\MiddlewareInterface;

/**
 * Contract for resolving middleware class strings to instantiated PSR-15 MiddlewareInterface objects.
 */
interface MiddlewareResolverInterface
{
    /**
     * Resolves a middleware class name or returns an existing middleware instance.
     *
     * @param class-string<MiddlewareInterface>|MiddlewareInterface $middleware Middleware class name or instance.
     *
     * @return MiddlewareInterface Resolved middleware instance.
     *
     * @throws LogicException When the middleware cannot be resolved from the container or does not implement MiddlewareInterface.
     */
    public function resolve(MiddlewareInterface|string $middleware): MiddlewareInterface;
}
