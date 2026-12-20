<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Middleware\PathPrefixMiddleware;
use Lucasbmmn\Framework\Presentation\Property\RoutingProperties;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class PathPrefixMiddlewareTest extends TestCase
{
    #[DataProvider('pathPrefixProvider')]
    public function testStripsPathPrefixCorrectly(string $pathPrefix, string $inputPath, string $expectedPath): void
    {
        $routingProps = new RoutingProperties(pathPrefix: $pathPrefix);
        $middleware = new PathPrefixMiddleware($routingProps);

        $request = new ServerRequest('GET', $inputPath);
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(static fn (ServerRequestInterface $req) => $req->getUri()->getPath() === $expectedPath))
            ->willReturn(new Response(200));

        $middleware->process($request, $handler);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function pathPrefixProvider(): iterable
    {
        return [
            'prefix stripped with subpath' => ['/api/v1', '/api/v1/users/42', '/users/42'],
            'exact prefix stripped to root' => ['/api/v1', '/api/v1', '/'],
            'prefix without trailing slash' => ['/api', '/api/items', '/items'],
            'prefix with trailing slash' => ['/api/', '/api/items', '/items'],
            'prefix substring boundary not stripped' => ['/api', '/api-docs', '/api-docs'],
            'prefix substring boundary word not stripped' => ['/api', '/apikeys/list', '/apikeys/list'],
            'non-matching path untruncated' => ['/api/v1', '/public/health', '/public/health'],
            'empty configured prefix' => ['', '/users/42', '/users/42'],
            'empty input path defaults to root' => ['', '', '/'],
        ];
    }
}
