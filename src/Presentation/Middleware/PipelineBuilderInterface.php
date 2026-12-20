<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use NoDiscard;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Fluent builder contract for assembling and ordering a PSR-15 middleware pipeline.
 */
interface PipelineBuilderInterface
{
    /**
     * Appends a middleware to the end of the pipeline.
     *
     * @param class-string<MiddlewareInterface>|MiddlewareInterface $middleware Middleware class name or instance.
     *
     * @return self Configured builder instance.
     *
     * @throws InvalidArgumentException If the middleware class name does not exist or does not implement MiddlewareInterface.
     */
    #[NoDiscard]
    public function add(MiddlewareInterface|string $middleware): self;

    /**
     * Alias for add().
     *
     * @param class-string<MiddlewareInterface>|MiddlewareInterface $middleware Middleware class name or instance.
     *
     * @return self Configured builder instance.
     *
     * @throws InvalidArgumentException If the middleware class name does not exist or does not implement MiddlewareInterface.
     */
    #[NoDiscard]
    public function pipe(MiddlewareInterface|string $middleware): self;

    /**
     * Appends a middleware to the pipeline only if the given condition evaluates to true.
     *
     * @param bool                                                  $condition  Condition deciding inclusion.
     * @param class-string<MiddlewareInterface>|MiddlewareInterface $middleware Middleware class name or instance.
     *
     * @return self Configured builder instance.
     *
     * @throws InvalidArgumentException If the middleware class name does not exist or does not implement MiddlewareInterface.
     */
    #[NoDiscard]
    public function addIf(bool $condition, MiddlewareInterface|string $middleware): self;

    /**
     * Prepends a middleware to the beginning of the pipeline.
     *
     * @param class-string<MiddlewareInterface>|MiddlewareInterface $middleware Middleware class name or instance.
     *
     * @return self Configured builder instance.
     *
     * @throws InvalidArgumentException If the middleware class name does not exist or does not implement MiddlewareInterface.
     */
    #[NoDiscard]
    public function prepend(MiddlewareInterface|string $middleware): self;

    /**
     * Inserts a middleware before a specific existing middleware class.
     *
     * @param class-string<MiddlewareInterface>                     $targetMiddlewareClass Target class name to locate.
     * @param class-string<MiddlewareInterface>|MiddlewareInterface $middleware            Middleware to insert.
     *
     * @return self Configured builder instance.
     *
     * @throws InvalidArgumentException If the middleware class name does not exist or does not implement MiddlewareInterface.
     */
    #[NoDiscard]
    public function insertBefore(string $targetMiddlewareClass, MiddlewareInterface|string $middleware): self;

    /**
     * Inserts a middleware after a specific existing middleware class.
     *
     * @param class-string<MiddlewareInterface>                     $targetMiddlewareClass Target class name to locate.
     * @param class-string<MiddlewareInterface>|MiddlewareInterface $middleware            Middleware to insert.
     *
     * @return self Configured builder instance.
     *
     * @throws InvalidArgumentException If the middleware class name does not exist or does not implement MiddlewareInterface.
     */
    #[NoDiscard]
    public function insertAfter(string $targetMiddlewareClass, MiddlewareInterface|string $middleware): self;

    /**
     * Removes a middleware by class name from the pipeline.
     *
     * @param class-string<MiddlewareInterface> $middlewareClass Class name of middleware to remove.
     *
     * @return self Configured builder instance.
     */
    #[NoDiscard]
    public function remove(string $middlewareClass): self;

    /**
     * Checks if a middleware class exists in the pipeline.
     *
     * @param class-string<MiddlewareInterface> $middlewareClass Middleware class name to locate.
     *
     * @return bool True if found, false otherwise.
     */
    public function has(string $middlewareClass): bool;

    /**
     * Returns the list of registered middlewares.
     *
     * @return list<class-string<MiddlewareInterface>|MiddlewareInterface> List of registered middleware definitions.
     */
    public function getMiddlewares(): array;

    /**
     * Sets the fallback request handler to invoke at the end of the pipeline.
     *
     * @param RequestHandlerInterface $fallbackHandler Terminal request handler.
     *
     * @return self Configured builder instance.
     */
    #[NoDiscard]
    public function withFallbackHandler(RequestHandlerInterface $fallbackHandler): self;

    /**
     * Sets the middleware resolver used to resolve middleware instances.
     *
     * @param MiddlewareResolverInterface $middlewareResolver Middleware resolver instance.
     *
     * @return self Configured builder instance.
     */
    #[NoDiscard]
    public function withMiddlewareResolver(MiddlewareResolverInterface $middlewareResolver): self;

    /**
     * Builds and returns a RequestHandlerInterface executing the pipeline.
     *
     * @return RequestHandlerInterface The compiled executable middleware handler.
     */
    #[NoDiscard]
    public function build(): RequestHandlerInterface;
}
