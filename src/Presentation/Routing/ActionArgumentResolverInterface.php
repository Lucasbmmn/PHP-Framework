<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Routing;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Contract for resolving controller action arguments from an HTTP server request and route variables.
 */
interface ActionArgumentResolverInterface
{
    /**
     * Resolves action arguments from the request and its route attributes.
     *
     * @param object                 $controller Target controller instance.
     * @param string                 $method     Name of the action method to invoke.
     * @param ServerRequestInterface $request    Current server request containing route attributes.
     *
     * @return list<mixed> Ordered list of resolved arguments to pass to the action.
     *
     * @throws InvalidArgumentException When the action method does not exist or a non-nullable required action parameter cannot be resolved.
     */
    public function resolveArguments(object $controller, string $method, ServerRequestInterface $request): array;
}
