<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use NoDiscard;
use Override;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Immutable builder for assembling PSR-15 middleware pipelines with insertion, removal, and conditional branching.
 */
final readonly class PipelineBuilder implements PipelineBuilderInterface
{
    /**
     * @param RequestHandlerInterface                                     $fallbackHandler    Fallback handler invoked at the end of the pipeline.
     * @param MiddlewareResolverInterface                                 $middlewareResolver Resolver resolving middleware class names to instances.
     * @param list<class-string<MiddlewareInterface>|MiddlewareInterface> $middlewares        Initial list of middleware definitions.
     */
    public function __construct(
        private RequestHandlerInterface $fallbackHandler,
        private MiddlewareResolverInterface $middlewareResolver,
        private array $middlewares = [],
    ) {}

    #[Override]
    #[NoDiscard]
    public function add(MiddlewareInterface|string $middleware): self
    {
        $this->assertValidMiddleware($middleware);
        $middlewares = $this->middlewares;
        $middlewares[] = $middleware;

        return clone ($this, ['middlewares' => $middlewares]);
    }

    #[Override]
    #[NoDiscard]
    public function pipe(MiddlewareInterface|string $middleware): self
    {
        return $this->add($middleware);
    }

    #[Override]
    #[NoDiscard]
    public function addIf(bool $condition, MiddlewareInterface|string $middleware): self
    {
        return $condition ? $this->add($middleware) : $this;
    }

    #[Override]
    #[NoDiscard]
    public function prepend(MiddlewareInterface|string $middleware): self
    {
        $this->assertValidMiddleware($middleware);
        $middlewares = $this->middlewares;
        array_unshift($middlewares, $middleware);

        return clone ($this, ['middlewares' => $middlewares]);
    }

    #[Override]
    #[NoDiscard]
    public function insertBefore(string $targetMiddlewareClass, MiddlewareInterface|string $middleware): self
    {
        $this->assertValidMiddleware($middleware);
        $middlewares = $this->middlewares;
        $index = $this->findMiddlewareIndex($targetMiddlewareClass);

        if ($index !== null) {
            array_splice($middlewares, $index, 0, [$middleware]);
        } else {
            $middlewares[] = $middleware;
        }

        return clone ($this, ['middlewares' => $middlewares]);
    }

    #[Override]
    #[NoDiscard]
    public function insertAfter(string $targetMiddlewareClass, MiddlewareInterface|string $middleware): self
    {
        $this->assertValidMiddleware($middleware);
        $middlewares = $this->middlewares;
        $index = $this->findMiddlewareIndex($targetMiddlewareClass);

        if ($index !== null) {
            array_splice($middlewares, $index + 1, 0, [$middleware]);
        } else {
            $middlewares[] = $middleware;
        }

        return clone ($this, ['middlewares' => $middlewares]);
    }

    #[Override]
    #[NoDiscard]
    public function remove(string $middlewareClass): self
    {
        $filtered = array_values(array_filter(
            $this->middlewares,
            fn ($m) => $this->getMiddlewareClassName($m) !== $middlewareClass,
        ));

        return clone ($this, ['middlewares' => $filtered]);
    }

    #[Override]
    public function has(string $middlewareClass): bool
    {
        return $this->findMiddlewareIndex($middlewareClass) !== null;
    }

    #[Override]
    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    #[Override]
    #[NoDiscard]
    public function withFallbackHandler(RequestHandlerInterface $fallbackHandler): self
    {
        return clone ($this, ['fallbackHandler' => $fallbackHandler]);
    }

    #[Override]
    #[NoDiscard]
    public function withMiddlewareResolver(MiddlewareResolverInterface $middlewareResolver): self
    {
        return clone ($this, ['middlewareResolver' => $middlewareResolver]);
    }

    #[Override]
    #[NoDiscard]
    public function build(): RequestHandlerInterface
    {
        return new RequestHandler(
            middlewares: $this->middlewares,
            fallbackHandler: $this->fallbackHandler,
            resolver: $this->middlewareResolver,
        );
    }

    /**
     * Asserts that the given middleware class exists and implements MiddlewareInterface.
     *
     * @param class-string<MiddlewareInterface>|MiddlewareInterface $middleware Middleware specification.
     *
     * @throws InvalidArgumentException If the class name is not a valid MiddlewareInterface.
     */
    private function assertValidMiddleware(MiddlewareInterface|string $middleware): void
    {
        if (is_string($middleware) && (!class_exists($middleware) || !is_subclass_of($middleware, MiddlewareInterface::class))) {
            throw new InvalidArgumentException("Middleware class '$middleware' must exist and implement " . MiddlewareInterface::class . '.');
        }
    }

    /**
     * Finds the array index of the first occurrence of a middleware class.
     *
     * @param string $middlewareClass Fully qualified class name.
     *
     * @return int|null Index of the middleware or null if not found.
     */
    private function findMiddlewareIndex(string $middlewareClass): ?int
    {
        return array_find_key(
            $this->middlewares,
            fn ($middleware) => $this->getMiddlewareClassName($middleware) === $middlewareClass,
        );
    }

    /**
     * Extracts the class name from a class string or instantiated object.
     *
     * @param MiddlewareInterface|string $middleware Middleware instance or class name.
     *
     * @return string Fully qualified class name.
     */
    private function getMiddlewareClassName(MiddlewareInterface|string $middleware): string
    {
        return is_string($middleware) ? $middleware : $middleware::class;
    }
}
