<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Http;

use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Lucasbmmn\Framework\Infrastructure\Http\AbstractHttpClient;
use Lucasbmmn\Framework\Infrastructure\Http\Exception\HttpClientException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\NullLogger;

final readonly class ConcreteHttpClient extends AbstractHttpClient
{
    /**
     * @param array<string, bool|float|int|string>                                               $pathParams
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams
     * @param array<string, mixed>                                                               $options
     *
     * @return array<string, mixed>
     */
    public function callGetJson(string $url, array $pathParams = [], array $queryParams = [], array $options = []): array
    {
        return $this->getJson($url, $pathParams, $queryParams, $options);
    }

    /**
     * @param array<string, mixed>                                                               $data
     * @param array<string, bool|float|int|string>                                               $pathParams
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams
     * @param array<string, mixed>                                                               $options
     *
     * @return array<string, mixed>
     */
    public function callPostJson(string $url, array $data = [], array $pathParams = [], array $queryParams = [], array $options = []): array
    {
        return $this->postJson($url, $data, $pathParams, $queryParams, $options);
    }

    /**
     * @param array<string, mixed>                                                               $data
     * @param array<string, bool|float|int|string>                                               $pathParams
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams
     * @param array<string, mixed>                                                               $options
     *
     * @return array<string, mixed>
     */
    public function callPutJson(string $url, array $data = [], array $pathParams = [], array $queryParams = [], array $options = []): array
    {
        return $this->putJson($url, $data, $pathParams, $queryParams, $options);
    }

    /**
     * @param array<string, mixed>                                                               $data
     * @param array<string, bool|float|int|string>                                               $pathParams
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams
     * @param array<string, mixed>                                                               $options
     *
     * @return array<string, mixed>
     */
    public function callPatchJson(string $url, array $data = [], array $pathParams = [], array $queryParams = [], array $options = []): array
    {
        return $this->patchJson($url, $data, $pathParams, $queryParams, $options);
    }

    /**
     * @param array<string, bool|float|int|string>                                               $pathParams
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams
     * @param array<string, mixed>                                                               $options
     *
     * @return array<string, mixed>
     */
    public function callDeleteJson(string $url, array $pathParams = [], array $queryParams = [], array $options = []): array
    {
        return $this->deleteJson($url, $pathParams, $queryParams, $options);
    }

    /**
     * @param array<string, bool|float|int|string>                                               $pathParams
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams
     * @param array<string, mixed>                                                               $options
     */
    public function callRequest(string $method, string $url, array $pathParams = [], array $queryParams = [], array $options = []): ResponseInterface
    {
        return $this->request($method, $url, $pathParams, $queryParams, $options);
    }

    /**
     * @param array<string, bool|float|int|string>                                               $pathParams
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams
     * @param array<string, mixed>                                                               $options
     */
    public function callCreateRequest(string $method, string $url, array $pathParams = [], array $queryParams = [], array $options = []): RequestInterface
    {
        return $this->createRequest($method, $url, $pathParams, $queryParams, $options);
    }
}

final class AbstractHttpClientTest extends TestCase
{
    public function testGetJsonSuccess(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->with(self::callback(static fn (RequestInterface $request) => $request->getMethod() === 'GET'
                    && (string) $request->getUri() === '/users/10?active=1'))
            ->willReturn(new Response(200, [], (string) json_encode(['id' => 10, 'name' => 'Alice'])));

        $client = $this->createClient($mockClient);
        $result = $client->callGetJson('/users/{id}', ['id' => 10], ['active' => '1']);

        self::assertSame(['id' => 10, 'name' => 'Alice'], $result);
    }

    public function testPostJsonSuccess(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->with(self::callback(static fn (RequestInterface $request) => $request->getMethod() === 'POST'
                    && (string) $request->getUri() === '/users'
                    && $request->getHeaderLine('Content-Type') === 'application/json'
                    && (string) $request->getBody() === json_encode(['name' => 'Bob'])))
            ->willReturn(new Response(201, [], (string) json_encode(['id' => 11, 'name' => 'Bob'])));

        $client = $this->createClient($mockClient);
        $result = $client->callPostJson('/users', ['name' => 'Bob']);

        self::assertSame(['id' => 11, 'name' => 'Bob'], $result);
    }

    public function testPutJsonSuccess(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->with(self::callback(static fn (RequestInterface $request) => $request->getMethod() === 'PUT'
                    && (string) $request->getUri() === '/users/11'
                    && $request->getHeaderLine('Content-Type') === 'application/json'
                    && (string) $request->getBody() === json_encode(['name' => 'Bobby'])))
            ->willReturn(new Response(200, [], (string) json_encode(['id' => 11, 'name' => 'Bobby'])));

        $client = $this->createClient($mockClient);
        $result = $client->callPutJson('/users/{id}', ['name' => 'Bobby'], ['id' => 11]);

        self::assertSame(['id' => 11, 'name' => 'Bobby'], $result);
    }

    public function testPatchJsonSuccess(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->with(self::callback(static fn (RequestInterface $request) => $request->getMethod() === 'PATCH'
                    && (string) $request->getUri() === '/users/11'
                    && $request->getHeaderLine('Content-Type') === 'application/json'
                    && (string) $request->getBody() === json_encode(['email' => 'bobby@example.com'])))
            ->willReturn(new Response(200, [], (string) json_encode(['id' => 11, 'email' => 'bobby@example.com'])));

        $client = $this->createClient($mockClient);
        $result = $client->callPatchJson('/users/{id}', ['email' => 'bobby@example.com'], ['id' => 11]);

        self::assertSame(['id' => 11, 'email' => 'bobby@example.com'], $result);
    }

    public function testDeleteJsonSuccess(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->with(self::callback(static fn (RequestInterface $request) => $request->getMethod() === 'DELETE'
                    && (string) $request->getUri() === '/users/11'))
            ->willReturn(new Response(200, [], (string) json_encode(['deleted' => true])));

        $client = $this->createClient($mockClient);
        $result = $client->callDeleteJson('/users/{id}', ['id' => 11]);

        self::assertSame(['deleted' => true], $result);
    }

    public function testRequestJsonThrowsHttpClientExceptionOnBadResponse(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $request = new Request('GET', '/test');
        $response = new Response(500, [], 'Internal error');

        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->willThrowException(new BadResponseException('Server error', $request, $response));

        $client = $this->createClient($mockClient);

        try {
            $client->callGetJson('/test');
            self::fail('Expected HttpClientException was not thrown');
        } catch (HttpClientException $e) {
            self::assertSame('Upstream API GET request failed with HTTP 500 for URL: /test', $e->getMessage());
            self::assertSame('GET', $e->getMethod());
            self::assertSame('/test', $e->getUrl());
            self::assertSame(500, $e->getUpstreamStatusCode());
            self::assertSame('Internal error', $e->getResponseBody());
        }
    }

    public function testRequestJsonThrowsHttpClientExceptionOnConnectException(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $request = new Request('GET', '/test');

        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->willThrowException(new ConnectException('Connection timed out', $request));

        $client = $this->createClient($mockClient);

        try {
            $client->callGetJson('/test');
            self::fail('Expected HttpClientException was not thrown');
        } catch (HttpClientException $e) {
            self::assertSame('HTTP GET request failed for URL /test: Connection timed out', $e->getMessage());
            self::assertSame('GET', $e->getMethod());
            self::assertSame('/test', $e->getUrl());
            self::assertNull($e->getUpstreamStatusCode());
            self::assertNull($e->getResponseBody());
        }
    }

    public function testBuildUrlWithBooleanPathParams(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->with(self::callback(static fn (RequestInterface $request) => (string) $request->getUri() === '/users/archived/true/active/false'))
            ->willReturn(new Response(200, [], (string) json_encode(['status' => 'ok'])));

        $client = $this->createClient($mockClient);
        $result = $client->callGetJson('/users/archived/{archived}/active/{active}', [
            'archived' => true,
            'active' => false,
        ]);

        self::assertSame(['status' => 'ok'], $result);
    }

    public function testBuildUrlMergesWithExistingQueryString(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->with(self::callback(static fn (RequestInterface $request) => (string) $request->getUri() === '/items?category=books&page=2&limit=10'))
            ->willReturn(new Response(200, [], (string) json_encode(['items' => []])));

        $client = $this->createClient($mockClient);
        $result = $client->callGetJson('/items?category=books', [], [
            'page' => 2,
            'limit' => 10,
        ]);

        self::assertSame(['items' => []], $result);
    }

    public function testRequestJsonThrowsHttpClientExceptionOn4xxResponseWithoutException(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->willReturn(new Response(404, [], 'Resource not found'));

        $client = $this->createClient($mockClient);

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessageIs('Upstream API GET request failed with HTTP 404 for URL: /not-found');

        $client->callGetJson('/not-found');
    }

    public function testRequestJsonThrowsHttpClientExceptionOn5xxResponseWithoutException(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->willReturn(new Response(502, [], 'Bad Gateway'));

        $client = $this->createClient($mockClient);

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessageIs('Upstream API POST request failed with HTTP 502 for URL: /fail');

        $client->callPostJson('/fail');
    }

    public function testRequestJsonDoesNotThrowWhenHttpErrorsIsFalse(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->willReturn(new Response(404, [], (string) json_encode(['error' => 'not found'])));

        $client = $this->createClient($mockClient);
        $result = $client->callGetJson('/not-found', options: ['http_errors' => false]);

        self::assertSame(['error' => 'not found'], $result);
    }

    public function testClientWorksWithNullLogger(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->willReturn(new Response(200, [], (string) json_encode(['ok' => true])));

        $client = $this->createClient($mockClient);
        $result = $client->callGetJson('/test');

        self::assertSame(['ok' => true], $result);
    }

    public function testRequestRawSuccess(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $expectedResponse = new Response(200, ['Content-Type' => 'text/plain'], 'Hello World');
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->willReturn($expectedResponse);

        $client = $this->createClient($mockClient);
        $response = $client->callRequest('GET', '/raw');

        self::assertSame($expectedResponse, $response);
        self::assertSame('Hello World', (string) $response->getBody());
    }

    public function testDecodeJsonWithEmptyBodyReturnsEmptyArray(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->willReturn(new Response(204, [], ''));

        $client = $this->createClient($mockClient);
        $result = $client->callDeleteJson('/items/1');

        self::assertSame([], $result);
    }

    public function testDecodeJsonWithScalarJsonThrowsHttpClientException(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->willReturn(new Response(200, [], 'true'));

        $client = $this->createClient($mockClient);

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessageIs('JSON response from GET /scalar did not decode to an array (got bool).');
        $client->callGetJson('/scalar');
    }

    public function testDecodeJsonThrowsHttpClientExceptionOnInvalidJson(): void
    {
        $mockClient = $this->createMock(ClientInterface::class);
        $mockClient->expects(self::once())
            ->method('sendRequest')
            ->willReturn(new Response(200, [], '<html>502 Bad Gateway</html>'));

        $client = $this->createClient($mockClient);

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessageIs('Failed to decode JSON response from GET /invalid-json: Syntax error');

        $client->callGetJson('/invalid-json');
    }

    public function testCreateRequestWithCustomHeadersAndBody(): void
    {
        $stubClient = self::createStub(ClientInterface::class);
        $client = $this->createClient($stubClient);

        $request = $client->callCreateRequest(
            method: 'POST',
            url: '/test',
            options: [
                'headers' => ['Authorization' => 'Bearer secret-token'],
                'body' => 'raw-payload',
                'version' => '1.1',
            ],
        );

        self::assertSame('POST', $request->getMethod());
        self::assertSame('/test', (string) $request->getUri());
        self::assertSame('Bearer secret-token', $request->getHeaderLine('Authorization'));
        self::assertSame('raw-payload', (string) $request->getBody());
        self::assertSame('1.1', $request->getProtocolVersion());
    }

    public function testExplicitFactoriesInjection(): void
    {
        $stubClient = self::createStub(ClientInterface::class);
        $httpFactory = new HttpFactory();

        $client = new ConcreteHttpClient(
            httpClient: $stubClient,
            logger: new NullLogger(),
            requestFactory: $httpFactory,
            streamFactory: $httpFactory,
            uriFactory: $httpFactory,
        );

        $request = $client->callCreateRequest('GET', '/users/{id}', ['id' => 42]);
        self::assertSame('/users/42', (string) $request->getUri());
    }

    public function testCreateRequestThrowsHttpClientExceptionOnInvalidJsonPayload(): void
    {
        $client = $this->createClient(self::createStub(ClientInterface::class));

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessageIs('Failed to encode JSON payload for POST request to /test: Inf and NaN cannot be JSON encoded');

        $client->callCreateRequest(
            method: 'POST',
            url: '/test',
            options: [
                'json' => ['invalid' => NAN],
            ],
        );
    }

    /**
     * Creates a ConcreteHttpClient instance configured with a mock PSR-18 client and null logger.
     *
     * @param ClientInterface $mockClient Mock HTTP client to use.
     *
     * @return ConcreteHttpClient Initialized client instance.
     */
    private function createClient(ClientInterface $mockClient): ConcreteHttpClient
    {
        $httpFactory = new HttpFactory();

        return new ConcreteHttpClient(
            httpClient: $mockClient,
            logger: new NullLogger(),
            requestFactory: $httpFactory,
            streamFactory: $httpFactory,
            uriFactory: $httpFactory,
        );
    }
}
