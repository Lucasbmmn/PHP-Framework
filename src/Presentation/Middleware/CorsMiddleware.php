<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Security\Property\CorsProperties;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Middleware handling Cross-Origin Resource Sharing (CORS) headers and preflight requests.
 *
 * Automatically responds to OPTIONS requests with a 204 No Content response and appends
 * configured Access-Control headers to all outgoing responses.
 *
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS MDN: Cross-Origin Resource Sharing (CORS).
 * @see https://fetch.spec.whatwg.org/#http-cors-protocol WHATWG: Fetch - CORS Protocol.
 */
final readonly class CorsMiddleware implements MiddlewareInterface
{
    /**
     * @param CorsProperties           $corsProperties  CORS headers and origin configuration.
     * @param ResponseFactoryInterface $responseFactory Factory used to generate 204 preflight responses.
     * @param LoggerInterface          $logger          Logger for recording CORS preflight handling.
     */
    public function __construct(
        private CorsProperties $corsProperties,
        private ResponseFactoryInterface $responseFactory,
        private LoggerInterface $logger,
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Handle CORS preflight OPTIONS request immediately
        if ($request->getMethod() === 'OPTIONS') {
            $this->logger->debug('Handling CORS OPTIONS preflight request', [
                'origin' => $request->getHeaderLine('Origin'),
                'path' => $request->getUri()->getPath(),
            ]);
            $response = $this->responseFactory->createResponse(HttpStatus::NO_CONTENT->value);
        } else {
            $response = $handler->handle($request);
        }

        return $this->applyCorsHeaders($response);
    }

    /**
     * Appends configured CORS headers to the outgoing response.
     *
     * @param ResponseInterface $response Outgoing HTTP response.
     *
     * @return ResponseInterface Response augmented with Access-Control-* headers.
     */
    private function applyCorsHeaders(ResponseInterface $response): ResponseInterface
    {
        return $response
            ->withHeader('Access-Control-Allow-Origin', $this->corsProperties->getAllowOrigin())
            ->withHeader('Access-Control-Allow-Methods', $this->corsProperties->getAllowMethods())
            ->withHeader('Access-Control-Allow-Headers', $this->corsProperties->getAllowHeaders());
    }
}
