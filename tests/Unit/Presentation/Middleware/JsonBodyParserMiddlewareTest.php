<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\Utils;
use Lucasbmmn\Framework\Presentation\Exception\BadRequestException;
use Lucasbmmn\Framework\Presentation\Middleware\JsonBodyParserMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\NullLogger;

final class JsonBodyParserMiddlewareTest extends TestCase
{
    /**
     * @param array<string, mixed> $expectedParsedBody
     */
    #[DataProvider('validJsonContentTypeProvider')]
    public function testParsesValidJsonBody(string $contentType, string $rawJson, array $expectedParsedBody): void
    {
        $request = new ServerRequest('POST', '/api/users')
            ->withHeader('Content-Type', $contentType)
            ->withBody(Utils::streamFor($rawJson));

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(static fn (ServerRequestInterface $req) => $req->getParsedBody() === $expectedParsedBody))
            ->willReturn(new Response(200));

        $middleware = new JsonBodyParserMiddleware(new NullLogger());
        $middleware->process($request, $handler);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<string, mixed>}>
     */
    public static function validJsonContentTypeProvider(): iterable
    {
        return [
            'standard application/json' => [
                'application/json',
                '{"username":"alice","role":"admin"}',
                ['username' => 'alice', 'role' => 'admin'],
            ],
            'application/json with charset' => [
                'application/json; charset=utf-8',
                '{"id":42,"active":true}',
                ['id' => 42, 'active' => true],
            ],
            'application/json with profile' => [
                'application/json; profile="https://example.com/schema"',
                '{"title":"Validation Error","status":422}',
                ['title' => 'Validation Error', 'status' => 422],
            ],
        ];
    }

    #[DataProvider('nonJsonOrEmptyPayloadProvider')]
    public function testIgnoresNonJsonPayloadOrEmptyBody(string $contentType, string $rawBody): void
    {
        $request = new ServerRequest('POST', '/api/upload')
            ->withHeader('Content-Type', $contentType)
            ->withBody(Utils::streamFor($rawBody));

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(static fn (ServerRequestInterface $req) => $req->getParsedBody() === null))
            ->willReturn(new Response(200));

        $middleware = new JsonBodyParserMiddleware(new NullLogger());
        $middleware->process($request, $handler);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function nonJsonOrEmptyPayloadProvider(): iterable
    {
        return [
            'plain text content type' => ['text/plain', 'raw plain string'],
            'html content type' => ['text/html', '<p>Hello</p>'],
            'empty body' => ['application/json', ''],
        ];
    }

    #[DataProvider('malformedJsonPayloadProvider')]
    public function testThrowsBadRequestExceptionOnMalformedJsonBody(string $contentType, string $rawBody): void
    {
        $request = new ServerRequest('POST', '/api/upload')
            ->withHeader('Content-Type', $contentType)
            ->withBody(Utils::streamFor($rawBody));

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())
            ->method('handle');

        $this->expectException(BadRequestException::class);
        $this->expectExceptionMessageIsOrContains('Malformed JSON request body');

        $middleware = new JsonBodyParserMiddleware(new NullLogger());
        $middleware->process($request, $handler);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function malformedJsonPayloadProvider(): iterable
    {
        return [
            'malformed json syntax' => ['application/json', '{unclosed_json:'],
            'invalid json trailing comma' => ['application/json; charset=utf-8', '{"name": "bob",}'],
            'broken json brackets' => ['application/json', '[1, 2,'],
        ];
    }
}
