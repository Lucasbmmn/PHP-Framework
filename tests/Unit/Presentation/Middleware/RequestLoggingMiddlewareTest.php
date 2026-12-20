<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Middleware\RequestLoggingMiddleware;
use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class RequestLoggingMiddlewareTest extends TestCase
{
    public function testLogsSuccessfulRequestAtInfoLevel(): void
    {
        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('info')
            ->with(
                self::stringContains('HTTP GET /api/users responded 200'),
                self::callback(static fn (array $context) => $context['method'] === 'GET'
                    && $context['path'] === '/api/users'
                    && $context['status_code'] === 200
                    && isset($context['duration_ms'])),
            );

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200));

        $middleware = new RequestLoggingMiddleware($mockLogger);
        $response = $middleware->process(new ServerRequest('GET', '/api/users'), $handler);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testLogsServerErrorAtErrorLevel(): void
    {
        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('error')
            ->with(
                self::stringContains('HTTP DELETE /api/items/1 responded 500'),
                self::callback(static fn (array $context) => $context['method'] === 'DELETE'
                    && $context['path'] === '/api/items/1'
                    && $context['status_code'] === 500),
            );

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(500));

        $middleware = new RequestLoggingMiddleware($mockLogger);
        $response = $middleware->process(new ServerRequest('DELETE', '/api/items/1'), $handler);

        self::assertSame(500, $response->getStatusCode());
    }

    public function testLogsEnrichedContextWithClientIpUserAgentMemoryAndIdentity(): void
    {
        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('info')
            ->with(
                self::stringContains('HTTP GET /api/me responded 200'),
                self::callback(static fn (array $context) => $context['method'] === 'GET'
                    && $context['path'] === '/api/me'
                    && $context['status_code'] === 200
                    && isset($context['duration_ms'], $context['memory_peak_mb'])
                    && $context['client_ip'] === '203.0.113.195'
                    && $context['user_agent'] === 'TestBrowser/1.0'
                    && $context['user_id'] === 42),
            );

        $handler = self::createStub(RequestHandlerInterface::class);
        $handler->method('handle')->willReturn(new Response(200));

        $identity = self::createStub(IdentityInterface::class);
        $identity->method('getIdentifier')->willReturn(42);

        $request = new ServerRequest('GET', '/api/me', [
            'X-Forwarded-For' => '203.0.113.195, 198.51.100.1',
            'User-Agent' => 'TestBrowser/1.0',
        ])->withAttribute('auth_identity', $identity);

        $middleware = new RequestLoggingMiddleware($mockLogger);
        $response = $middleware->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testLogsPipelineExceptionAndRethrows(): void
    {
        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('error')
            ->with(
                self::stringContains('HTTP GET /api/crash failed with exception'),
                self::callback(static fn (array $context) => $context['method'] === 'GET'
                    && $context['path'] === '/api/crash'
                    && $context['status_code'] === 500
                    && isset($context['duration_ms'], $context['exception'])),
            );

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new RuntimeException('Catastrophic failure'));

        $middleware = new RequestLoggingMiddleware($mockLogger);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Catastrophic failure');
        $middleware->process(new ServerRequest('GET', '/api/crash'), $handler);
    }
}
