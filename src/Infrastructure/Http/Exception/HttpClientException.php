<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Http\Exception;

use Lucasbmmn\Framework\Exception\BadGatewayExceptionInterface;
use Lucasbmmn\Framework\Exception\RuntimeException;
use Throwable;

/**
 * Exception thrown when an outgoing HTTP request to an upstream service fails.
 */
class HttpClientException extends RuntimeException implements BadGatewayExceptionInterface
{
    /**
     * @param string         $message            Error message.
     * @param string         $method             HTTP method of the failed request.
     * @param string         $url                Target URL of the failed request.
     * @param int|null       $upstreamStatusCode Upstream HTTP response status code, if available.
     * @param string|null    $responseBody       Raw upstream response body, if available.
     * @param int            $code               Exception code.
     * @param Throwable|null $previous           Previous cause exception.
     */
    public function __construct(
        string $message,
        private readonly string $method,
        private readonly string $url,
        private readonly ?int $upstreamStatusCode = null,
        private readonly ?string $responseBody = null,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getUpstreamStatusCode(): ?int
    {
        return $this->upstreamStatusCode;
    }

    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }
}
