<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProvider;
use Lucasbmmn\Framework\Presentation\Middleware\RequestIdMiddleware;
use Monolog\ResettableInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

interface ResettableLoggerMock extends LoggerInterface, ResettableInterface {}

final class RequestIdMiddlewareTest extends TestCase
{
    public function testGeneratesAndAttachesRequestId(): void
    {
        $provider = new RequestIdProvider();
        $middleware = new RequestIdMiddleware($provider, new NullLogger());

        $request = new ServerRequest('GET', '/test');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(static fn (ServerRequestInterface $req) => is_string($req->getAttribute('request_id')) && $req->getAttribute('request_id') !== ''))
            ->willReturn(new Response(200));

        $response = $middleware->process($request, $handler);

        self::assertTrue($response->hasHeader('X-Request-ID'));
        self::assertNotSame('', $response->getHeaderLine('X-Request-ID'));
    }

    public function testReusesValidIncomingHeaderRequestId(): void
    {
        $provider = new RequestIdProvider();
        $middleware = new RequestIdMiddleware($provider, new NullLogger());

        $request = new ServerRequest('GET', '/test')
            ->withHeader('X-Request-ID', 'custom-req-id-123');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(static fn (ServerRequestInterface $req) => $req->getAttribute('request_id') === 'custom-req-id-123'))
            ->willReturn(new Response(200));

        $response = $middleware->process($request, $handler);

        self::assertSame('custom-req-id-123', $response->getHeaderLine('X-Request-ID'));
    }

    public function testResetsResettableLoggerInFinallyBlock(): void
    {
        $provider = new RequestIdProvider();
        $mockLogger = $this->createMock(ResettableLoggerMock::class);
        $mockLogger->expects(self::once())
            ->method('reset');

        $middleware = new RequestIdMiddleware($provider, $mockLogger);

        $request = new ServerRequest('GET', '/test');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200));

        $middleware->process($request, $handler);
    }
}
