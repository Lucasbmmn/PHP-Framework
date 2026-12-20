<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for Cross-Origin Resource Sharing (CORS) headers.
 *
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS MDN: Cross-Origin Resource Sharing (CORS).
 * @see https://fetch.spec.whatwg.org/#http-cors-protocol WHATWG: Fetch - CORS Protocol.
 */
#[Property('security.cors')]
final readonly class CorsProperties
{
    /**
     * @param string $allowOrigin  Allowed origin(s) for CORS requests.
     * @param string $allowMethods Allowed HTTP methods.
     * @param string $allowHeaders Allowed HTTP headers.
     */
    public function __construct(
        private string $allowOrigin = '',
        private string $allowMethods = 'GET, POST, PUT, DELETE, OPTIONS',
        private string $allowHeaders = 'Content-Type, Authorization, X-API-Key',
    ) {}

    public function getAllowOrigin(): string
    {
        return $this->allowOrigin;
    }

    public function getAllowMethods(): string
    {
        return $this->allowMethods;
    }

    public function getAllowHeaders(): string
    {
        return $this->allowHeaders;
    }
}
