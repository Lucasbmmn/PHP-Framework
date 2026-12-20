<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Application;

use Lucasbmmn\Framework\Async\PostResponse\NullPostResponseTaskProcessor;
use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessorInterface;
use Lucasbmmn\Framework\Presentation\Emitter\EmitterInterface;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Main application kernel managing the HTTP lifecycle.
 *
 * Dispatches incoming PSR-7 server requests through the middleware pipeline,
 * emits the resulting PSR-7 response, and triggers post-response background tasks.
 */
final readonly class Application implements ApplicationInterface
{
    /**
     * @param RequestHandlerInterface            $requestHandler            Terminal request handler / pipeline entrypoint.
     * @param EmitterInterface                   $emitter                   HTTP response emitter.
     * @param LoggerInterface                    $logger                    Logger for recording kernel errors.
     * @param PostResponseTaskProcessorInterface $postResponseTaskProcessor Processor for deferred post-response tasks.
     */
    public function __construct(
        private RequestHandlerInterface $requestHandler,
        private EmitterInterface $emitter,
        private LoggerInterface $logger,
        private PostResponseTaskProcessorInterface $postResponseTaskProcessor = new NullPostResponseTaskProcessor(),
    ) {}

    #[Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->requestHandler->handle($request);
    }

    #[Override]
    public function emit(ResponseInterface $response): void
    {
        $this->emitter->emit($response);
    }

    #[Override]
    public function processPostResponse(): void
    {
        $this->postResponseTaskProcessor->process();
    }

    #[Override]
    public function run(ServerRequestInterface $request): void
    {
        try {
            $response = $this->handle($request);
        } catch (Throwable $e) {
            $this->logger->critical('Unhandled exception during HTTP request handling', [
                'path' => $request->getUri()->getPath(),
                'method' => $request->getMethod(),
                'exception' => $e,
            ]);

            throw $e;
        }

        try {
            $this->emit($response);
        } catch (Throwable $e) {
            $this->logger->critical('Failed to emit HTTP response', [
                'path' => $request->getUri()->getPath(),
                'method' => $request->getMethod(),
                'exception' => $e,
            ]);

            throw $e;
        }

        try {
            $this->processPostResponse();
        } catch (Throwable $e) {
            $this->logger->critical('Failed to process post-response tasks', [
                'path' => $request->getUri()->getPath(),
                'method' => $request->getMethod(),
                'exception' => $e,
            ]);

            throw $e;
        }
    }
}
