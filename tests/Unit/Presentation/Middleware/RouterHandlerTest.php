<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use FastRoute\Dispatcher;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Presentation\Exception\MethodNotAllowedException;
use Lucasbmmn\Framework\Presentation\Exception\NotFoundException;
use Lucasbmmn\Framework\Presentation\Middleware\RouterHandler;
use Lucasbmmn\Framework\Presentation\Routing\ActionArgumentResolver;
use Lucasbmmn\Framework\Presentation\Routing\ControllerResolverInterface;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class DummyController
{
    public function show(ServerRequest $request): Response
    {
        $id = $request->getAttribute('id');
        $idString = is_scalar($id) ? (string) $id : '';

        return new Response(200, [], "User $idString");
    }

    // @phpstan-ignore method.unused (Tested via reflection/dynamic router dispatch)
    private function hidden(): Response
    {
        return new Response(200);
    }
}

final class TypedController
{
    public function show(int $id, ServerRequest $request): Response
    {
        return new Response(200, [], "User $id " . $request->getMethod());
    }
}

final class RouterHandlerTest extends TestCase
{
    private ActionArgumentResolver $argumentResolver;
    private LoggerInterface $logger;

    #[Override]
    protected function setUp(): void
    {
        $this->argumentResolver = new ActionArgumentResolver();
        $this->logger = self::createStub(LoggerInterface::class);
    }

    public function testHandlesFoundRoute(): void
    {
        $dispatcher = $this->createMock(Dispatcher::class);
        $dispatcher->expects(self::once())
            ->method('dispatch')
            ->with('GET', '/users/42')
            ->willReturn([
                Dispatcher::FOUND,
                [DummyController::class, 'show'],
                ['id' => '42'],
            ]);

        $resolver = $this->createMock(ControllerResolverInterface::class);
        $resolver->expects(self::once())
            ->method('resolve')
            ->with(DummyController::class)
            ->willReturn(new DummyController());

        $handler = new RouterHandler($dispatcher, $resolver, $this->argumentResolver, $this->logger);
        $request = new ServerRequest('GET', '/users/42');

        $response = $handler->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('User 42', (string) $response->getBody());
    }

    public function testHandlesFoundRouteWithTypedParameters(): void
    {
        $dispatcher = $this->createMock(Dispatcher::class);
        $dispatcher->expects(self::once())
            ->method('dispatch')
            ->with('GET', '/users/42')
            ->willReturn([
                Dispatcher::FOUND,
                [TypedController::class, 'show'],
                ['id' => '42'],
            ]);

        $resolver = $this->createMock(ControllerResolverInterface::class);
        $resolver->expects(self::once())
            ->method('resolve')
            ->with(TypedController::class)
            ->willReturn(new TypedController());

        $handler = new RouterHandler($dispatcher, $resolver, $this->argumentResolver, $this->logger);
        $request = new ServerRequest('GET', '/users/42');

        $response = $handler->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('User 42 GET', (string) $response->getBody());
    }

    public function testThrowsNotFoundExceptionOnNotFound(): void
    {
        $dispatcher = $this->createMock(Dispatcher::class);
        $dispatcher->expects(self::once())
            ->method('dispatch')
            ->with('GET', '/unknown')
            ->willReturn([Dispatcher::NOT_FOUND]);

        $resolver = self::createStub(ControllerResolverInterface::class);
        $handler = new RouterHandler($dispatcher, $resolver, $this->argumentResolver, $this->logger);

        $this->expectException(NotFoundException::class);
        $handler->handle(new ServerRequest('GET', '/unknown'));
    }

    public function testThrowsMethodNotAllowedException(): void
    {
        $dispatcher = $this->createMock(Dispatcher::class);
        $dispatcher->expects(self::once())
            ->method('dispatch')
            ->with('POST', '/users/42')
            ->willReturn([Dispatcher::METHOD_NOT_ALLOWED, ['GET']]);

        $resolver = self::createStub(ControllerResolverInterface::class);
        $handler = new RouterHandler($dispatcher, $resolver, $this->argumentResolver, $this->logger);

        $this->expectException(MethodNotAllowedException::class);
        $handler->handle(new ServerRequest('POST', '/users/42'));
    }

    public function testThrowsInvalidArgumentExceptionWhenArgumentResolutionFails(): void
    {
        $dispatcher = $this->createMock(Dispatcher::class);
        $dispatcher->expects(self::once())
            ->method('dispatch')
            ->with('GET', '/users/42')
            ->willReturn([
                Dispatcher::FOUND,
                [TypedController::class, 'show'],
                [], // Missing required 'id' attribute
            ]);

        $resolver = $this->createMock(ControllerResolverInterface::class);
        $resolver->expects(self::once())
            ->method('resolve')
            ->with(TypedController::class)
            ->willReturn(new TypedController());

        $handler = new RouterHandler($dispatcher, $resolver, $this->argumentResolver, $this->logger);

        $this->expectException(InvalidArgumentException::class);
        $handler->handle(new ServerRequest('GET', '/users/42'));
    }

    public function testThrowsLogicExceptionWhenControllerActionIsNotCallable(): void
    {
        $dispatcher = $this->createMock(Dispatcher::class);
        $dispatcher->expects(self::once())
            ->method('dispatch')
            ->with('GET', '/users/42')
            ->willReturn([
                Dispatcher::FOUND,
                [DummyController::class, 'hidden'],
                ['id' => '42'],
            ]);

        $resolver = $this->createMock(ControllerResolverInterface::class);
        $resolver->expects(self::once())
            ->method('resolve')
            ->with(DummyController::class)
            ->willReturn(new DummyController());

        $handler = new RouterHandler($dispatcher, $resolver, $this->argumentResolver, $this->logger);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs("Controller action 'Tests\\Unit\\Presentation\\Middleware\\DummyController::hidden' is not callable.");
        $handler->handle(new ServerRequest('GET', '/users/42'));
    }
}
