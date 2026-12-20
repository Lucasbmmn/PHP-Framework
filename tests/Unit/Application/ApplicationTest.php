<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Application\Application;
use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessorInterface;
use Lucasbmmn\Framework\Presentation\Emitter\EmitterInterface;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

final class ApplicationTest extends TestCase
{
    private RequestHandlerInterface $requestHandler;
    private EmitterInterface $emitter;
    private LoggerInterface $logger;

    #[Override]
    protected function setUp(): void
    {
        $this->requestHandler = self::createStub(RequestHandlerInterface::class);
        $this->emitter = self::createStub(EmitterInterface::class);
        $this->logger = new NullLogger();
    }

    public function testHandleDelegatesToRequestHandler(): void
    {
        $request = new ServerRequest('GET', '/test');
        $expectedResponse = new Response(200);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with($request)
            ->willReturn($expectedResponse);

        $app = new Application(
            requestHandler: $handler,
            emitter: $this->emitter,
            logger: $this->logger,
        );

        $response = $app->handle($request);
        self::assertSame($expectedResponse, $response);
    }

    public function testEmitDelegatesToEmitter(): void
    {
        $response = new Response(200);

        $emitter = $this->createMock(EmitterInterface::class);
        $emitter->expects(self::once())
            ->method('emit')
            ->with($response);

        $app = new Application(
            requestHandler: $this->requestHandler,
            emitter: $emitter,
            logger: $this->logger,
        );

        $app->emit($response);
    }

    public function testProcessPostResponseExecutesProcessorWhenPresent(): void
    {
        $processor = $this->createMock(PostResponseTaskProcessorInterface::class);
        $processor->expects(self::once())->method('process');

        $app = new Application(
            requestHandler: $this->requestHandler,
            emitter: $this->emitter,
            logger: $this->logger,
            postResponseTaskProcessor: $processor,
        );

        $app->processPostResponse();
    }

    public function testProcessPostResponseDefaultsToNullProcessor(): void
    {
        $app = new Application(
            requestHandler: $this->requestHandler,
            emitter: $this->emitter,
            logger: $this->logger,
        );

        $app->processPostResponse();
        $this->expectNotToPerformAssertions();
    }

    public function testRunExecutesCompletePipeline(): void
    {
        $requestHandler = $this->createMock(RequestHandlerInterface::class);
        $emitter = $this->createMock(EmitterInterface::class);
        $postProcessor = $this->createMock(PostResponseTaskProcessorInterface::class);

        $response = new Response(200);

        $requestHandler->expects(self::once())
            ->method('handle')
            ->willReturn($response);

        $emitter->expects(self::once())
            ->method('emit')
            ->with($response);

        $postProcessor->expects(self::once())
            ->method('process');

        $app = new Application(
            requestHandler: $requestHandler,
            emitter: $emitter,
            logger: $this->logger,
            postResponseTaskProcessor: $postProcessor,
        );

        $app->run(new ServerRequest('GET', '/test'));
    }

    public function testRunLogsCriticalAndRethrowsWhenHandleFails(): void
    {
        $handleException = new RuntimeException('Failed in middleware pipeline');
        $requestHandler = $this->createMock(RequestHandlerInterface::class);
        $requestHandler->expects(self::once())
            ->method('handle')
            ->willThrowException($handleException);

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('critical')
            ->with(
                'Unhandled exception during HTTP request handling',
                self::callback(static fn (array $context) => $context['path'] === '/test' && $context['method'] === 'GET' && $context['exception'] === $handleException),
            );

        $app = new Application(
            requestHandler: $requestHandler,
            emitter: $this->emitter,
            logger: $mockLogger,
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Failed in middleware pipeline');
        $app->run(new ServerRequest('GET', '/test'));
    }

    public function testRunLogsCriticalAndRethrowsWhenEmitFails(): void
    {
        $requestHandler = self::createStub(RequestHandlerInterface::class);
        $requestHandler->method('handle')->willReturn(new Response(200));

        $emitterException = new RuntimeException('Failed to emit response');
        $emitter = $this->createMock(EmitterInterface::class);
        $emitter->expects(self::once())
            ->method('emit')
            ->willThrowException($emitterException);

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('critical')
            ->with(
                'Failed to emit HTTP response',
                self::callback(static fn (array $context) => $context['path'] === '/test' && $context['method'] === 'GET' && $context['exception'] === $emitterException),
            );

        $app = new Application(
            requestHandler: $requestHandler,
            emitter: $emitter,
            logger: $mockLogger,
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Failed to emit response');
        $app->run(new ServerRequest('GET', '/test'));
    }

    public function testRunLogsCriticalAndRethrowsWhenPostResponseFails(): void
    {
        $requestHandler = self::createStub(RequestHandlerInterface::class);
        $requestHandler->method('handle')->willReturn(new Response(200));

        $postException = new RuntimeException('Post response failed');
        $postProcessor = $this->createMock(PostResponseTaskProcessorInterface::class);
        $postProcessor->expects(self::once())
            ->method('process')
            ->willThrowException($postException);

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('critical')
            ->with(
                'Failed to process post-response tasks',
                self::callback(static fn (array $context) => $context['path'] === '/test' && $context['method'] === 'GET' && $context['exception'] === $postException),
            );

        $app = new Application(
            requestHandler: $requestHandler,
            emitter: $this->emitter,
            logger: $mockLogger,
            postResponseTaskProcessor: $postProcessor,
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Post response failed');
        $app->run(new ServerRequest('GET', '/test'));
    }
}
