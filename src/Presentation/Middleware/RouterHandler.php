<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use FastRoute\Dispatcher;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Presentation\Exception\MethodNotAllowedException;
use Lucasbmmn\Framework\Presentation\Exception\NotFoundException;
use Lucasbmmn\Framework\Presentation\Routing\ActionArgumentResolverInterface;
use Lucasbmmn\Framework\Presentation\Routing\ControllerResolverInterface;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Terminal PSR-15 request handler that dispatches matched routes to controller actions.
 *
 * Coordinates FastRoute dispatcher results, resolves the target controller and arguments,
 * extracts route path parameters into request attributes, and executes the controller action.
 */
final readonly class RouterHandler implements RequestHandlerInterface
{
    /**
     * @param Dispatcher                      $dispatcher         FastRoute route dispatcher instance.
     * @param ControllerResolverInterface     $controllerResolver Resolver for instantiating controller classes.
     * @param ActionArgumentResolverInterface $argumentResolver   Resolver for resolving controller method parameters.
     * @param LoggerInterface                 $logger             Logger for recording routing decisions.
     */
    public function __construct(
        private Dispatcher $dispatcher,
        private ControllerResolverInterface $controllerResolver,
        private ActionArgumentResolverInterface $argumentResolver,
        private LoggerInterface $logger,
    ) {}

    /**
     * @throws MethodNotAllowedException When HTTP method is not allowed for the matched route.
     * @throws NotFoundException         When no matching route is found.
     * @throws LogicException            When controller cannot be resolved.
     * @throws InvalidArgumentException  When controller action or arguments cannot be resolved.
     */
    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $httpMethod = $request->getMethod();
        $uri = $request->getUri()->getPath();

        /** @var array<int, mixed> $routeInfo */
        $routeInfo = $this->dispatcher->dispatch($httpMethod, $uri);

        return match ($routeInfo[0]) {
            Dispatcher::FOUND => $this->dispatchMatchedRoute($request, $routeInfo, $httpMethod, $uri),
            Dispatcher::METHOD_NOT_ALLOWED => $this->handleMethodNotAllowed($httpMethod, $uri, $routeInfo),
            default => $this->handleNotFound($httpMethod, $uri),
        };
    }

    /**
     * Executes the controller action for a matched route.
     *
     * @param ServerRequestInterface $request    Server request instance.
     * @param array<int, mixed>      $routeInfo  FastRoute dispatch result.
     * @param string                 $httpMethod HTTP request method.
     * @param string                 $uri        HTTP request URI path.
     *
     * @return ResponseInterface Controller action response.
     *
     * @throws LogicException           When controller cannot be resolved or does not return a ResponseInterface.
     * @throws InvalidArgumentException When controller action arguments cannot be resolved.
     */
    private function dispatchMatchedRoute(
        ServerRequestInterface $request,
        array $routeInfo,
        string $httpMethod,
        string $uri,
    ): ResponseInterface {
        /** @var array<string, mixed> $vars */
        $vars = is_array($routeInfo[2] ?? null) ? $routeInfo[2] : [];
        foreach ($vars as $name => $value) {
            $request = $request->withAttribute($name, $value);
        }

        /** @var array{0: class-string, 1: string} $handlerInfo */
        $handlerInfo = $routeInfo[1];
        [$controllerClass, $method] = $handlerInfo;
        $controller = $this->controllerResolver->resolve($controllerClass);

        $arguments = $this->argumentResolver->resolveArguments($controller, $method, $request);
        $this->logger->debug('Matched route dispatched to controller action', [
            'method' => $httpMethod,
            'uri' => $uri,
            'controller' => $controllerClass,
            'action' => $method,
        ]);

        $action = [$controller, $method];
        if (!is_callable($action)) {
            throw new LogicException("Controller action '$controllerClass::$method' is not callable.");
        }

        $response = $action(...$arguments);
        if (!$response instanceof ResponseInterface) {
            throw new LogicException(sprintf(
                'Controller action "%s::%s" must return an instance of "%s", got "%s".',
                $controllerClass,
                $method,
                ResponseInterface::class,
                get_debug_type($response),
            ));
        }

        return $response;
    }

    /**
     * Logs and throws an HTTP 405 Method Not Allowed exception.
     *
     * @param string            $httpMethod HTTP request method.
     * @param string            $uri        HTTP request URI path.
     * @param array<int, mixed> $routeInfo  FastRoute dispatch result.
     *
     * @throws MethodNotAllowedException
     */
    private function handleMethodNotAllowed(string $httpMethod, string $uri, array $routeInfo): never
    {
        /** @var list<string> $allowedMethods */
        $allowedMethods = $routeInfo[1] ?? [];
        $this->logger->debug('Route method not allowed', [
            'method' => $httpMethod,
            'uri' => $uri,
            'allowed_methods' => $allowedMethods,
        ]);

        throw new MethodNotAllowedException();
    }

    /**
     * Logs and throws an HTTP 404 Not Found exception.
     *
     * @param string $httpMethod HTTP request method.
     * @param string $uri        HTTP request URI path.
     *
     * @throws NotFoundException
     */
    private function handleNotFound(string $httpMethod, string $uri): never
    {
        $this->logger->debug('Route not found', [
            'method' => $httpMethod,
            'uri' => $uri,
        ]);

        throw new NotFoundException();
    }
}
