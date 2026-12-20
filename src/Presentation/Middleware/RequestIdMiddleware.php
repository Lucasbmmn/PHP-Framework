<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProviderInterface;
use Monolog\ResettableInterface;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Middleware that manages correlation request IDs for incoming HTTP requests.
 *
 * Extracts incoming X-Request-ID headers or generates a new request ID, associates it with
 * the request attributes and logging context, attaches it to the response header, and cleans up on completion.
 */
final readonly class RequestIdMiddleware implements MiddlewareInterface
{
    /**
     * @param RequestIdProviderInterface $requestIdProvider Provider for getting and generating correlation request IDs.
     * @param LoggerInterface            $logger            Logger whose context or buffer is reset after request execution.
     */
    public function __construct(
        private RequestIdProviderInterface $requestIdProvider,
        private LoggerInterface $logger,
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $headerRequestId = $request->getHeaderLine('X-Request-ID');
        if ($headerRequestId !== '' && preg_match('/^[a-zA-Z0-9_\-]+$/', $headerRequestId) === 1) {
            $this->requestIdProvider->setRequestId($headerRequestId);
        }

        $requestId = $this->requestIdProvider->getRequestId();
        $request = $request->withAttribute('request_id', $requestId);

        try {
            $response = $handler->handle($request);

            return $response->withHeader('X-Request-ID', $requestId);
        } finally {
            if ($this->logger instanceof ResettableInterface || method_exists($this->logger, 'reset')) {
                $this->logger->reset();
            }
            $this->requestIdProvider->reset();
        }
    }
}
