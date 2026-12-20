<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Middleware\ResponseHeaderMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

final class ResponseHeaderMiddlewareTest extends TestCase
{
    /**
     * @param array<string, string> $initialHeaders
     */
    #[DataProvider('responseContentTypeProvider')]
    public function testSetsOrPreservesContentType(array $initialHeaders, string $expectedContentType): void
    {
        $request = new ServerRequest('GET', '/test');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200, $initialHeaders));

        $middleware = new ResponseHeaderMiddleware();
        $response = $middleware->process($request, $handler);

        self::assertSame($expectedContentType, $response->getHeaderLine('Content-Type'));
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function responseContentTypeProvider(): iterable
    {
        return [
            'missing content-type defaults to json' => [[], 'application/json'],
            'existing html content-type preserved' => [['Content-Type' => 'text/html; charset=utf-8'], 'text/html; charset=utf-8'],
            'existing custom xml preserved' => [['Content-Type' => 'application/xml'], 'application/xml'],
        ];
    }
}
