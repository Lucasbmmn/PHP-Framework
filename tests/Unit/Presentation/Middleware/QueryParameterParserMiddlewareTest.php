<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Middleware\QueryParameterParserMiddleware;
use Lucasbmmn\Framework\Presentation\Parser\QueryParameterParser;
use Lucasbmmn\Framework\Presentation\Property\QueryParserProperties;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class QueryParameterParserMiddlewareTest extends TestCase
{
    private QueryParameterParserMiddleware $middleware;

    #[Override]
    protected function setUp(): void
    {
        $parser = new QueryParameterParser(new QueryParserProperties());
        $this->middleware = new QueryParameterParserMiddleware($parser);
    }

    public function testProcessParsesRepeatedAndJsonQueryParams(): void
    {
        $request = new ServerRequest('GET', '/items?query=1&query=2&json=[1,2]&page=1');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(static function (ServerRequestInterface $req) {
                $params = $req->getQueryParams();

                return $params['query'] === ['1', '2']
                    && $params['json'] === [1, 2]
                    && $params['page'] === '1';
            }))
            ->willReturn(new Response(200));

        $response = $this->middleware->process($request, $handler);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testProcessDoesNotOverwriteQueryParamsWhenQueryStringEmpty(): void
    {
        $request = new ServerRequest('GET', '/items')
            ->withQueryParams(['existing' => 'val']);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(static fn (ServerRequestInterface $req) => $req->getQueryParams() === ['existing' => 'val']))
            ->willReturn(new Response(200));

        $response = $this->middleware->process($request, $handler);
        self::assertSame(200, $response->getStatusCode());
    }
}
