<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Formatter;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Response formatter strategy that encodes payloads into JSON HTTP responses.
 */
final readonly class JsonResponseFormatter implements ResponseFormatterStrategyInterface
{
    /**
     * @param ResponseFactoryInterface $responseFactory PSR-17 factory for generating HTTP responses.
     */
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
    ) {}

    #[Override]
    public function supports(string $format): bool
    {
        return in_array(strtolower($format), [
            'json',
            'application/json',
            'application/problem+json',
            'text/json',
        ], true);
    }

    #[Override]
    public function format(
        mixed $data,
        HttpStatus $status = HttpStatus::OK,
        array $options = [],
    ): ResponseInterface {
        if ($status === HttpStatus::NO_CONTENT) {
            return $this->responseFactory->createResponse(HttpStatus::NO_CONTENT->value);
        }

        $contentType = isset($options['content_type']) && is_string($options['content_type'])
            ? $options['content_type']
            : 'application/json';

        $response = $this->responseFactory->createResponse($status->value)
            ->withHeader('Content-Type', $contentType);

        if ($data !== null) {
            $encoded = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $response->getBody()->write($encoded !== false ? $encoded : '');
        }

        return $response;
    }
}
