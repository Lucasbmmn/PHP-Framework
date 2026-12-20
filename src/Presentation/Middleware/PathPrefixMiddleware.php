<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Presentation\Property\RoutingProperties;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Middleware that normalizes the request URI by stripping a configured base path prefix.
 *
 * Allows applications deployed under subdirectories or URL prefixes to handle routes
 * relative to the application root.
 */
final readonly class PathPrefixMiddleware implements MiddlewareInterface
{
    /**
     * @param RoutingProperties $routingProperties Routing properties containing the base path prefix.
     */
    public function __construct(
        private RoutingProperties $routingProperties,
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $uri = $request->getUri();
        $path = $uri->getPath();
        $path = rawurldecode($path);

        $pathPrefix = rtrim($this->routingProperties->getPathPrefix(), '/');
        if ($pathPrefix !== '') {
            if ($path === $pathPrefix) {
                $path = '/';
            } elseif (str_starts_with($path, "$pathPrefix/")) {
                $path = substr($path, strlen($pathPrefix));
            }
        }

        if ($path === '') {
            $path = '/';
        }

        $request = $request->withUri($uri->withPath($path));

        return $handler->handle($request);
    }
}
