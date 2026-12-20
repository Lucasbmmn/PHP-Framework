<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Presentation\Exception\BadRequestException;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Middleware that parses incoming JSON request bodies.
 *
 * For requests with a JSON Content-Type, validates and decodes the payload,
 * populating parsed body data onto the PSR-7 ServerRequestInterface.
 */
final readonly class JsonBodyParserMiddleware implements MiddlewareInterface
{
    /**
     * @param LoggerInterface $logger Logger for recording malformed JSON payloads.
     */
    public function __construct(
        private LoggerInterface $logger,
    ) {}

    /**
     * @throws BadRequestException When the request body contains invalid JSON.
     */
    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $contentType = $request->getHeaderLine('Content-Type');
        if (str_contains($contentType, 'application/json')) {
            $body = (string) $request->getBody();
            if ($body !== '') {
                if (!json_validate($body)) {
                    $this->logger->info('Malformed JSON request body received', [
                        'path' => $request->getUri()->getPath(),
                        'method' => $request->getMethod(),
                        'error' => json_last_error_msg(),
                    ]);

                    throw new BadRequestException('Malformed JSON request body: ' . json_last_error_msg(), errorCode: 'JSON_MALFORMED');
                }

                $data = json_decode($body, true);
                $request = $request->withParsedBody(is_array($data) ? $data : null);
            }
        }

        return $handler->handle($request);
    }
}
