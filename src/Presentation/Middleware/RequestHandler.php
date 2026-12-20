<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Exception\LogicException;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-15 request handler implementation executing a sequential stack of middleware with a fallback handler.
 */
final readonly class RequestHandler implements RequestHandlerInterface
{
    /**
     * @param list<class-string<MiddlewareInterface>|MiddlewareInterface> $middlewares     Middleware definitions or instances.
     * @param RequestHandlerInterface                                     $fallbackHandler Fallback dispatcher once the middleware stack is finished.
     * @param MiddlewareResolverInterface                                 $resolver        Resolver used to resolve middleware definitions.
     */
    public function __construct(
        private array $middlewares,
        private RequestHandlerInterface $fallbackHandler,
        private MiddlewareResolverInterface $resolver,
    ) {}

    /**
     * @throws LogicException When a middleware fails to resolve from the container.
     */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->middlewares === []) {
            return $this->fallbackHandler->handle($request);
        }

        $first = $this->middlewares[0];
        $middleware = $this->resolver->resolve($first);
        $next = new self(array_slice($this->middlewares, 1), $this->fallbackHandler, $this->resolver);

        return $middleware->process($request, $next);
    }
}
