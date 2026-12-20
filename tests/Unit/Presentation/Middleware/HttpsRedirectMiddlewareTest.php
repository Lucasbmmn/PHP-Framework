<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\Uri;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\Middleware\HttpsRedirectMiddleware;
use Lucasbmmn\Framework\Security\Property\HttpsProperties;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class HttpsRedirectMiddlewareTest extends TestCase
{
    private HttpFactory $httpFactory;
    private NullLogger $logger;

    #[Override]
    protected function setUp(): void
    {
        $this->httpFactory = new HttpFactory();
        $this->logger = new NullLogger();
    }

    public function testDoesNothingWhenForceHttpsIsDisabled(): void
    {
        $properties = new HttpsProperties(forceHttps: false);
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        $request = new ServerRequest('GET', 'http://example.com/api/test');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with($request)
            ->willReturn(new Response(200, [], 'OK'));

        $response = $middleware->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
        self::assertFalse($response->hasHeader('Location'));
    }

    public function testRedirectsInsecureHttpRequest(): void
    {
        $properties = new HttpsProperties(forceHttps: true);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())
            ->method('info')
            ->with(
                'Insecure request redirected to HTTPS',
                self::callback(static fn (array $ctx) => $ctx['target_url'] === 'https://example.com/api/test' && $ctx['status_code'] === 308),
            );

        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $logger);

        $request = new ServerRequest('POST', 'http://example.com/api/test');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        $response = $middleware->process($request, $handler);

        self::assertSame(308, $response->getStatusCode());
        self::assertSame('https://example.com/api/test', $response->getHeaderLine('Location'));
    }

    public function testRedirectsWithCustomStatusCodeAndStripsPort80(): void
    {
        $properties = new HttpsProperties(forceHttps: true, statusCode: HttpStatus::MOVED_PERMANENTLY);
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        $uri = new Uri('http://example.com:80/api/users');
        $request = (new ServerRequest('GET', $uri));
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        $response = $middleware->process($request, $handler);

        self::assertSame(301, $response->getStatusCode());
        self::assertSame('https://example.com/api/users', $response->getHeaderLine('Location'));
    }

    public function testAllowsSecureHttpsRequest(): void
    {
        $properties = new HttpsProperties(forceHttps: true);
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        $request = new ServerRequest('GET', 'https://example.com/api/test');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with($request)
            ->willReturn(new Response(200, [], 'OK'));

        $response = $middleware->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testRecognizesXForwardedProtoHeader(): void
    {
        $properties = new HttpsProperties(forceHttps: true, checkProxyHeaders: true);
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        $request = new ServerRequest('GET', 'http://example.com/api/test')
            ->withHeader('X-Forwarded-Proto', 'https');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200, [], 'OK'));

        $response = $middleware->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testRecognizesMultiValueXForwardedProto(): void
    {
        $properties = new HttpsProperties(forceHttps: true, checkProxyHeaders: true);
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        $request = new ServerRequest('GET', 'http://example.com/api/test')
            ->withHeader('X-Forwarded-Proto', 'https, http');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200, [], 'OK'));

        $response = $middleware->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testRecognizesAlternativeProxySslHeaders(): void
    {
        $properties = new HttpsProperties(forceHttps: true, checkProxyHeaders: true);
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        // Test X-Forwarded-Ssl: on
        $requestSsl = new ServerRequest('GET', 'http://example.com/api/test')
            ->withHeader('X-Forwarded-Ssl', 'on');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')->willReturn(new Response(200));
        self::assertSame(200, $middleware->process($requestSsl, $handler)->getStatusCode());

        // Test Front-End-Https: on
        $requestFrontEnd = new ServerRequest('GET', 'http://example.com/api/test')
            ->withHeader('Front-End-Https', 'on');
        $handler2 = $this->createMock(RequestHandlerInterface::class);
        $handler2->expects(self::once())->method('handle')->willReturn(new Response(200));
        self::assertSame(200, $middleware->process($requestFrontEnd, $handler2)->getStatusCode());
    }

    public function testIgnoresProxyHeadersWhenDisabled(): void
    {
        $properties = new HttpsProperties(forceHttps: true, checkProxyHeaders: false);
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        $request = new ServerRequest('GET', 'http://example.com/api/test')
            ->withHeader('X-Forwarded-Proto', 'https');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        $response = $middleware->process($request, $handler);

        self::assertSame(308, $response->getStatusCode());
        self::assertSame('https://example.com/api/test', $response->getHeaderLine('Location'));
    }

    public function testAttachesHstsHeaderWhenEnabled(): void
    {
        $properties = new HttpsProperties(
            forceHttps: true,
            hsts: true,
            hstsMaxAge: 31536000,
            hstsIncludeSubDomains: true,
            hstsPreload: true,
        );
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        $request = new ServerRequest('GET', 'https://example.com/api/test');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200, [], 'OK'));

        $response = $middleware->process($request, $handler);

        self::assertSame(
            'max-age=31536000; includeSubDomains; preload',
            $response->getHeaderLine('Strict-Transport-Security'),
        );
    }

    public function testHstsHeaderExcludesSubdomainsWhenConfigured(): void
    {
        $properties = new HttpsProperties(
            forceHttps: true,
            hsts: true,
            hstsMaxAge: 60,
            hstsIncludeSubDomains: false,
            hstsPreload: false,
        );
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        $request = new ServerRequest('GET', 'https://example.com/api/test');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200));

        $response = $middleware->process($request, $handler);

        self::assertSame('max-age=60', $response->getHeaderLine('Strict-Transport-Security'));
    }

    public function testPreservesExistingHstsHeader(): void
    {
        $properties = new HttpsProperties(forceHttps: true, hsts: true, hstsMaxAge: 100);
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        $request = new ServerRequest('GET', 'https://example.com/api/test');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200, ['Strict-Transport-Security' => 'max-age=9999']));

        $response = $middleware->process($request, $handler);

        self::assertSame('max-age=9999', $response->getHeaderLine('Strict-Transport-Security'));
    }

    public function testRedirectInsecureHttpRequestStripsPort80(): void
    {
        $properties = new HttpsProperties(forceHttps: true);
        $middleware = new HttpsRedirectMiddleware($properties, $this->httpFactory, $this->logger);

        $request = new ServerRequest('GET', 'http://example.com:80/api/test');
        $handler = self::createStub(RequestHandlerInterface::class);

        $response = $middleware->process($request, $handler);

        self::assertSame(308, $response->getStatusCode());
        self::assertSame('https://example.com/api/test', $response->getHeaderLine('Location'));
    }
}
