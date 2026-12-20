<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Application\Property\AppProperties;
use Lucasbmmn\Framework\Exception\NotFoundExceptionInterface;
use Lucasbmmn\Framework\Infrastructure\Clock\SystemClock;
use Lucasbmmn\Framework\Infrastructure\Config\Enum\EnvironmentEnum;
use Lucasbmmn\Framework\Presentation\Dto\ErrorResponseDto;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistry;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistryInterface;
use Lucasbmmn\Framework\Presentation\Exception\HttpException;
use Lucasbmmn\Framework\Presentation\Exception\NotFoundException;
use Lucasbmmn\Framework\Presentation\Middleware\ErrorHandlerMiddleware;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterInterface;
use Lucasbmmn\Framework\Presentation\View\Property\ViewProperties;
use Lucasbmmn\Framework\Validation\Exception\ValidationException;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

final class ErrorHandlerMiddlewareTest extends TestCase
{
    private ClockInterface $clock;
    private ViewProperties $viewProperties;
    private ExceptionHandlerRegistryInterface $registry;

    #[Override]
    protected function setUp(): void
    {
        $this->clock = new SystemClock(new DateTimeZone('UTC'));
        $this->viewProperties = new ViewProperties();
        $this->registry = new ExceptionHandlerRegistry();
    }

    public function testHandlesHttpExceptionAndFormatsErrorResponse(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => $dto->getStatus() === HttpStatus::NOT_FOUND
                    && $dto->getPath() === '/api/users/999'
                    && $dto->getRequestId() === 'req-9876'),
                'json',
                HttpStatus::NOT_FOUND,
                [],
            )
            ->willReturn(new Response(404, ['Content-Type' => 'application/json']));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/999')
            ->withAttribute('request_id', 'req-9876');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new NotFoundException('User not found.'));

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testHandlesServerErrorHttpExceptionInProductionMaskingMessage(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => str_starts_with($dto->getMessage() ?? '', 'An unexpected error occurred.')),
                'json',
                HttpStatus::INTERNAL_SERVER_ERROR,
                [],
            )
            ->willReturn(new Response(500));

        $appProps = new AppProperties(EnvironmentEnum::PRODUCTION, debug: false);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/internal');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new class('Database deadlocked internally', HttpStatus::INTERNAL_SERVER_ERROR) extends HttpException {});

        $response = $middleware->process($request, $handler);
        self::assertSame(500, $response->getStatusCode());
    }

    public function testHandlesValidationExceptionExtractingViolations(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => $dto->getError() === 'Unprocessable Content'
                    && $dto->getCode() === 'VALIDATION_FAILED'
                    && $dto->getViolations() === ['name' => ['Name required']]),
                'json',
                HttpStatus::UNPROCESSABLE_ENTITY,
                [],
            )
            ->willReturn(new Response(422));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('POST', '/api/users');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new ValidationException(['name' => ['Name required']]));

        $response = $middleware->process($request, $handler);
        self::assertSame(422, $response->getStatusCode());
    }

    public function testHandlesUncaughtThrowableWithDebugEnabled(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => str_contains($dto->getMessage() ?? '', 'Critical unhandled crash')),
                'json',
                HttpStatus::INTERNAL_SERVER_ERROR,
                [],
            )
            ->willReturn(new Response(500));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/crash');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new RuntimeException('Critical unhandled crash'));

        $response = $middleware->process($request, $handler);
        self::assertSame(500, $response->getStatusCode());
    }

    public function testHandlesUncaughtThrowableWithDebugDisabled(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => $dto->getMessage() === 'An unexpected error occurred.'),
                'json',
                HttpStatus::INTERNAL_SERVER_ERROR,
                [],
            )
            ->willReturn(new Response(500));

        $appProps = new AppProperties(EnvironmentEnum::PRODUCTION, debug: false);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/crash');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new RuntimeException('Critical unhandled crash'));

        $response = $middleware->process($request, $handler);
        self::assertSame(500, $response->getStatusCode());
    }

    public function testRendersHtmlResponseWhenAcceptHeaderContainsHtml(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->method('supports')
            ->willReturnCallback(static fn (string $f) => in_array($f, ['text/html', 'application/xhtml+xml', 'html'], true));

        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::isInstanceOf(ErrorResponseDto::class),
                'text/html',
                HttpStatus::NOT_FOUND,
                ['template' => 'errors/404.tpl'],
            )
            ->willReturn(new Response(404, ['Content-Type' => 'text/html'], '<h1>Not Found</h1>'));

        $viewProps = new ViewProperties(errorTemplates: [404 => 'errors/404.tpl']);
        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $viewProps, $this->registry);

        $request = new ServerRequest('GET', '/missing-page')
            ->withHeader('Accept', 'text/html,application/xhtml+xml');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new NotFoundException());

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
        self::assertSame('<h1>Not Found</h1>', (string) $response->getBody());
    }

    public function testRendersDefaultErrorTemplateWhenNoSpecificMapped(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->method('supports')
            ->willReturnCallback(static fn (string $f) => in_array($f, ['text/html', 'html'], true));

        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::isInstanceOf(ErrorResponseDto::class),
                'text/html',
                HttpStatus::NOT_FOUND,
                ['template' => '404'],
            )
            ->willReturn(new Response(404, ['Content-Type' => 'text/html'], '<h1>404</h1>'));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/missing-page')
            ->withHeader('Accept', 'text/html');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new NotFoundException('Missing'));

        $response = $middleware->process($request, $handler);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('<h1>404</h1>', (string) $response->getBody());
    }

    public function testHandlesUncaughtThrowableForHtmlRequest(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->method('supports')
            ->willReturnCallback(static fn (string $f) => in_array($f, ['text/html', 'html'], true));

        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::isInstanceOf(ErrorResponseDto::class),
                'text/html',
                HttpStatus::INTERNAL_SERVER_ERROR,
                ['template' => '500'],
            )
            ->willReturn(new Response(500, ['Content-Type' => 'text/html'], '<h1>500</h1>'));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/crash')
            ->withHeader('Accept', 'text/html');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new RuntimeException('Fatal boom'));

        $response = $middleware->process($request, $handler);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('<h1>500</h1>', (string) $response->getBody());
    }

    public function testResolvesRequestIdFromHeaderWhenAttributeAbsent(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => $dto->getRequestId() === 'header-uuid-5678'),
                'json',
                HttpStatus::INTERNAL_SERVER_ERROR,
                [],
            )
            ->willReturn(new Response(500));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/crash')
            ->withHeader('X-Request-ID', 'header-uuid-5678');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new RuntimeException('Crash'));

        $response = $middleware->process($request, $handler);
        self::assertSame(500, $response->getStatusCode());
    }

    public function testResolvesCustomHttpExceptionWithArbitraryStatus(): void
    {
        $customException = new class('Too many attempts', HttpStatus::TOO_MANY_REQUESTS, 'RATE_LIMIT_EXCEEDED') extends HttpException {};

        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => $dto->getStatus() === HttpStatus::TOO_MANY_REQUESTS
                    && $dto->getCode() === 'RATE_LIMIT_EXCEEDED'
                    && $dto->getError() === 'Too Many Requests'),
                'json',
                HttpStatus::TOO_MANY_REQUESTS,
                [],
            )
            ->willReturn(new Response(429));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/rate-limited');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException($customException);

        $response = $middleware->process($request, $handler);
        self::assertSame(429, $response->getStatusCode());
    }

    public function testHandlesExceptionMappedViaExceptionHandlerRegistry(): void
    {
        $domainException = new class('User #42 was not found.') extends DomainException {};

        $this->registry->map($domainException::class, HttpStatus::NOT_FOUND, 'USER_NOT_FOUND');

        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => $dto->getError() === 'Not Found'
                    && $dto->getCode() === 'USER_NOT_FOUND'
                    && str_contains($dto->getMessage() ?? '', 'User #42 was not found.')),
                'json',
                HttpStatus::NOT_FOUND,
                [],
            )
            ->willReturn(new Response(404));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/users/42');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException($domainException);

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testHandlesMappedException5xxMaskingInProduction(): void
    {
        $serverException = new class('Database cluster unavailable') extends RuntimeException {};

        $this->registry->map($serverException::class, HttpStatus::SERVICE_UNAVAILABLE, 'SERVICE_UNAVAILABLE');

        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => $dto->getError() === 'Service Unavailable'
                    && $dto->getCode() === 'SERVICE_UNAVAILABLE'
                    && $dto->getMessage() === 'An unexpected error occurred.'),
                'json',
                HttpStatus::SERVICE_UNAVAILABLE,
                [],
            )
            ->willReturn(new Response(503));

        $appProps = new AppProperties(EnvironmentEnum::PRODUCTION, debug: false);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/service-check');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException($serverException);

        $response = $middleware->process($request, $handler);
        self::assertSame(503, $response->getStatusCode());
    }

    public function testHandlesExceptionImplementingNotFoundExceptionInterface(): void
    {
        $notFoundException = new class('Product #99 not found.') extends DomainException implements NotFoundExceptionInterface {};

        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => $dto->getError() === 'Not Found'
                    && $dto->getCode() === 'RESOURCE_NOT_FOUND'
                    && $dto->getStatus() === HttpStatus::NOT_FOUND
                    && str_contains($dto->getMessage() ?? '', 'Product #99 not found.')),
                'json',
                HttpStatus::NOT_FOUND,
                [],
            )
            ->willReturn(new Response(404));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/products/99');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException($notFoundException);

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testCustomClockInjectedIsUsedForErrorTimestamp(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $fixedTime = new DateTimeImmutable('2026-08-25 10:00:00');
        $clock = $this->createMock(ClockInterface::class);
        $clock->expects(self::once())
            ->method('now')
            ->willReturn($fixedTime);

        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn ($dto) => $dto instanceof ErrorResponseDto
                    && $dto->getTimestamp() === $fixedTime),
                'json',
                HttpStatus::INTERNAL_SERVER_ERROR,
                [],
            )
            ->willReturn(new Response(500));

        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $clock, $this->viewProperties, $this->registry);
        $request = new ServerRequest('GET', '/api/test');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new RuntimeException('Boom'));

        $response = $middleware->process($request, $handler);
        self::assertSame(500, $response->getStatusCode());
    }

    public function testHandlesClientErrorHttpExceptionInProductionDoesNotLeakFilePath(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => $dto->getStatus() === HttpStatus::NOT_FOUND
                    && $dto->getMessage() === 'User not found.'
                    && !str_contains($dto->getMessage(), '.php')
                    && !str_contains($dto->getMessage(), ' in ')),
                'json',
                HttpStatus::NOT_FOUND,
                [],
            )
            ->willReturn(new Response(404));

        $appProps = new AppProperties(EnvironmentEnum::PRODUCTION, debug: false);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/999');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new NotFoundException('User not found.'));

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testHandlesClientErrorMappedExceptionInProductionDoesNotLeakFilePath(): void
    {
        $domainException = new class('Resource #123 is missing.') extends DomainException {};
        $this->registry->map($domainException::class, HttpStatus::NOT_FOUND, 'RESOURCE_NOT_FOUND');

        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::callback(static fn (ErrorResponseDto $dto) => $dto->getStatus() === HttpStatus::NOT_FOUND
                    && $dto->getMessage() === 'Resource #123 is missing.'
                    && !str_contains($dto->getMessage(), '.php')),
                'json',
                HttpStatus::NOT_FOUND,
                [],
            )
            ->willReturn(new Response(404));

        $appProps = new AppProperties(EnvironmentEnum::PRODUCTION, debug: false);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/items/123');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException($domainException);

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testResolvesXmlFormatWhenAcceptHeaderContainsXml(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->method('supports')
            ->willReturnCallback(static fn (string $f) => $f === 'application/xml');

        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::isInstanceOf(ErrorResponseDto::class),
                'application/xml',
                HttpStatus::NOT_FOUND,
                [],
            )
            ->willReturn(new Response(404, ['Content-Type' => 'application/xml']));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/999')
            ->withHeader('Accept', 'application/xml');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new NotFoundException('User not found.'));

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testResolvesXmlFormatWhenAcceptHeaderContainsTextXml(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->method('supports')
            ->willReturnCallback(static fn (string $f) => $f === 'text/xml');

        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::isInstanceOf(ErrorResponseDto::class),
                'text/xml',
                HttpStatus::NOT_FOUND,
                [],
            )
            ->willReturn(new Response(404, ['Content-Type' => 'text/xml']));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/999')
            ->withHeader('Accept', 'text/xml');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new NotFoundException('User not found.'));

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testFallsBackToJsonWhenRequestedFormatterFails(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->method('supports')
            ->willReturnCallback(static fn (string $f) => $f === 'application/xml');

        $callCount = 0;
        $formatter->expects(self::exactly(2))
            ->method('format')
            ->willReturnCallback(function (...$args) use (&$callCount) {
                $callCount++;
                if ($callCount === 1) {
                    $this->assertSame('application/xml', $args[1]);

                    throw new RuntimeException('XML formatter unavailable');
                }
                $this->assertSame('json', $args[1]);

                return new Response(404, ['Content-Type' => 'application/json']);
            });

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/999')
            ->withHeader('Accept', 'application/xml');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new NotFoundException('User not found.'));

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testFallsBackToJsonWhenRequestedMimeTypeUnsupportedByAnyFormatter(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->method('supports')->willReturn(false);

        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::isInstanceOf(ErrorResponseDto::class),
                'json',
                HttpStatus::NOT_FOUND,
                [],
            )
            ->willReturn(new Response(404, ['Content-Type' => 'application/json']));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/999')
            ->withHeader('Accept', 'application/custom-unknown');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new NotFoundException('User not found.'));

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testNegotiatesNextSupportedCandidateFromAcceptHeader(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->method('supports')
            ->willReturnCallback(static fn (string $f) => $f === 'text/html');

        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::isInstanceOf(ErrorResponseDto::class),
                'text/html',
                HttpStatus::NOT_FOUND,
                self::anything(),
            )
            ->willReturn(new Response(404, ['Content-Type' => 'text/html']));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/999')
            ->withHeader('Accept', 'application/xml;q=0.9, text/html;q=0.8');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new NotFoundException('User not found.'));

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testSupportsProblemJsonMimeTypeNegotiation(): void
    {
        $formatter = $this->createMock(ResponseFormatterInterface::class);
        $formatter->method('supports')
            ->willReturnCallback(static fn (string $f) => $f === 'application/problem+json');

        $formatter->expects(self::once())
            ->method('format')
            ->with(
                self::isInstanceOf(ErrorResponseDto::class),
                'application/problem+json',
                HttpStatus::NOT_FOUND,
                [],
            )
            ->willReturn(new Response(404, ['Content-Type' => 'application/problem+json']));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/999')
            ->withHeader('Accept', 'application/problem+json, application/json');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->willThrowException(new NotFoundException('User not found.'));

        $response = $middleware->process($request, $handler);
        self::assertSame(404, $response->getStatusCode());
    }

    public function testFallsBackToPlainJsonResponseWhenJsonFormatterFails(): void
    {
        $formatter = self::createStub(ResponseFormatterInterface::class);
        $formatter->method('supports')->willReturn(false);
        $formatter->method('format')->willThrowException(new RuntimeException('JSON format failure'));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/999');
        $handler = self::createStub(RequestHandlerInterface::class);
        $handler->method('handle')->willThrowException(new NotFoundException('User not found.'));

        $response = $middleware->process($request, $handler);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $data = json_decode((string) $response->getBody(), true);
        self::assertIsArray($data);
        self::assertSame(404, $data['status']);
    }

    public function testFallsBackToPlainJsonResponseWhenXmlAndJsonFallbackBothFail(): void
    {
        $formatter = self::createStub(ResponseFormatterInterface::class);
        $formatter->method('supports')->willReturnCallback(static fn (string $f) => $f === 'application/xml');
        $formatter->method('format')->willThrowException(new RuntimeException('Fatal formatter crash'));

        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);
        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $this->clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/users/999')
            ->withHeader('Accept', 'application/xml');
        $handler = self::createStub(RequestHandlerInterface::class);
        $handler->method('handle')->willThrowException(new NotFoundException('User not found.'));

        $response = $middleware->process($request, $handler);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
    }

    public function testReturnsPlainJson500WhenInternalErrorOccursDuringHandling(): void
    {
        $formatter = self::createStub(ResponseFormatterInterface::class);
        $appProps = new AppProperties(EnvironmentEnum::DEVELOPMENT, debug: true);

        $clock = self::createStub(ClockInterface::class);
        $clock->method('now')->willThrowException(new RuntimeException('Clock exploded'));

        $middleware = new ErrorHandlerMiddleware($formatter, $appProps, new NullLogger(), $clock, $this->viewProperties, $this->registry);

        $request = new ServerRequest('GET', '/api/test');
        $handler = self::createStub(RequestHandlerInterface::class);
        $handler->method('handle')->willThrowException(new RuntimeException('Original failure'));

        $response = $middleware->process($request, $handler);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $data = json_decode((string) $response->getBody(), true);
        self::assertIsArray($data);
        self::assertSame(500, $data['status']);
    }
}
