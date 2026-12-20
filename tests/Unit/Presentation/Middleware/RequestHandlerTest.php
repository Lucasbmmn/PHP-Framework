<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Middleware\MiddlewareResolverInterface;
use Lucasbmmn\Framework\Presentation\Middleware\RequestHandler;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class DummyHeaderMiddleware implements MiddlewareInterface
{
    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        return $response->withHeader('X-Middleware', 'Executed');
    }
}

final class RequestHandlerTest extends TestCase
{
    public function testExecutesMiddlewarePipelineAndFallback(): void
    {
        $resolver = $this->createMock(MiddlewareResolverInterface::class);
        $resolver->expects(self::once())
            ->method('resolve')
            ->with(DummyHeaderMiddleware::class)
            ->willReturn(new DummyHeaderMiddleware());

        $fallbackHandler = $this->createMock(RequestHandlerInterface::class);
        $fallbackHandler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200, [], 'Fallback response'));

        $pipeline = new RequestHandler(
            middlewares: [DummyHeaderMiddleware::class],
            fallbackHandler: $fallbackHandler,
            resolver: $resolver,
        );

        $response = $pipeline->handle(new ServerRequest('GET', '/test'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Executed', $response->getHeaderLine('X-Middleware'));
        self::assertSame('Fallback response', (string) $response->getBody());
    }

    public function testHandlesEmptyMiddlewareListDirectlyWithFallback(): void
    {
        $fallbackHandler = $this->createMock(RequestHandlerInterface::class);
        $fallbackHandler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200, [], 'Direct fallback'));

        $resolver = self::createStub(MiddlewareResolverInterface::class);

        $pipeline = new RequestHandler(
            middlewares: [],
            fallbackHandler: $fallbackHandler,
            resolver: $resolver,
        );

        $response = $pipeline->handle(new ServerRequest('GET', '/test'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Direct fallback', (string) $response->getBody());
    }

    public function testExecutesMiddlewareInstanceThroughResolver(): void
    {
        $instance = new DummyHeaderMiddleware();
        $resolver = $this->createMock(MiddlewareResolverInterface::class);
        $resolver->expects(self::once())
            ->method('resolve')
            ->with($instance)
            ->willReturn($instance);

        $fallbackHandler = $this->createMock(RequestHandlerInterface::class);
        $fallbackHandler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200, [], 'Fallback response'));

        $pipeline = new RequestHandler(
            middlewares: [$instance],
            fallbackHandler: $fallbackHandler,
            resolver: $resolver,
        );

        $response = $pipeline->handle(new ServerRequest('GET', '/test'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Executed', $response->getHeaderLine('X-Middleware'));
    }
}
