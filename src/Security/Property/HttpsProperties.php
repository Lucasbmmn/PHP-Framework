<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Property;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for HTTPS redirection and HTTP Strict Transport Security (HSTS).
 *
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Strict-Transport-Security MDN: Strict-Transport-Security.
 * @see https://datatracker.ietf.org/doc/html/rfc6797 RFC 6797: HTTP Strict Transport Security (HSTS).
 * @see https://datatracker.ietf.org/doc/html/rfc9110#section-15.4.9 RFC 9110: Status Code 308 (Permanent Redirect).
 */
#[Property('security.https')]
final readonly class HttpsProperties
{
    /**
     * @param bool       $forceHttps            Whether to redirect insecure HTTP requests to HTTPS.
     * @param HttpStatus $statusCode            HTTP status code for redirection (default 308 to preserve method and body).
     * @param bool       $checkProxyHeaders     Whether to inspect reverse proxy headers (e.g. X-Forwarded-Proto).
     * @param bool       $hsts                  Whether to send the Strict-Transport-Security header on HTTPS responses.
     * @param int        $hstsMaxAge            Time-to-live for HSTS policy in seconds (default 31536000: 1 year).
     * @param bool       $hstsIncludeSubDomains Whether to apply HSTS policy to all subdomains.
     * @param bool       $hstsPreload           Whether to allow domain to be submitted to browser HSTS preload list.
     */
    public function __construct(
        private bool $forceHttps = false,
        private HttpStatus $statusCode = HttpStatus::PERMANENT_REDIRECT,
        private bool $checkProxyHeaders = true,
        private bool $hsts = false,
        private int $hstsMaxAge = 31536000,
        private bool $hstsIncludeSubDomains = true,
        private bool $hstsPreload = false,
    ) {}

    public function isForceHttps(): bool
    {
        return $this->forceHttps;
    }

    public function getStatusCode(): HttpStatus
    {
        return $this->statusCode;
    }

    public function isCheckProxyHeaders(): bool
    {
        return $this->checkProxyHeaders;
    }

    public function isHsts(): bool
    {
        return $this->hsts;
    }

    public function getHstsMaxAge(): int
    {
        return $this->hstsMaxAge;
    }

    public function isHstsIncludeSubDomains(): bool
    {
        return $this->hstsIncludeSubDomains;
    }

    public function isHstsPreload(): bool
    {
        return $this->hstsPreload;
    }
}
