<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Middleware\CorsMiddleware;
use Lucasbmmn\Framework\Security\Property\CorsProperties;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\NullLogger;

final class CorsMiddlewareTest extends TestCase
{
    private CorsProperties $corsProperties;
    private HttpFactory $httpFactory;

    #[Override]
    protected function setUp(): void
    {
        $this->corsProperties = new CorsProperties(
            allowOrigin: 'https://app.example.com',
            allowMethods: 'GET, POST, PUT, DELETE, OPTIONS',
            allowHeaders: 'Content-Type, Authorization, X-API-Key',
        );
        $this->httpFactory = new HttpFactory();
    }

    public function testHandlesOptionsPreflightDirectly(): void
    {
        $middleware = new CorsMiddleware($this->corsProperties, $this->httpFactory, new NullLogger());

        $request = new ServerRequest('OPTIONS', '/api/resource')
            ->withHeader('Origin', 'https://app.example.com');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        $response = $middleware->process($request, $handler);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('https://app.example.com', $response->getHeaderLine('Access-Control-Allow-Origin'));
        self::assertSame('GET, POST, PUT, DELETE, OPTIONS', $response->getHeaderLine('Access-Control-Allow-Methods'));
        self::assertSame('Content-Type, Authorization, X-API-Key', $response->getHeaderLine('Access-Control-Allow-Headers'));
    }

    public function testAppliesCorsHeadersToStandardRequest(): void
    {
        $middleware = new CorsMiddleware($this->corsProperties, $this->httpFactory, new NullLogger());

        $request = new ServerRequest('GET', '/api/users');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200, ['Content-Type' => 'application/json']));

        $response = $middleware->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('https://app.example.com', $response->getHeaderLine('Access-Control-Allow-Origin'));
    }
}
