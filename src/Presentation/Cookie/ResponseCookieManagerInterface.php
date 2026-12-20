<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Cookie;

use Psr\Http\Message\ResponseInterface;

/**
 * Contract for managing HTTP response cookies and Set-Cookie headers.
 *
 * @see https://datatracker.ietf.org/doc/html/draft-ietf-httpbis-rfc6265bis RFC 6265bis: Cookies: HTTP State Management Mechanism.
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie MDN: Set-Cookie Header.
 */
interface ResponseCookieManagerInterface
{
    /**
     * Attaches a Cookie to the given PSR-7 Response by adding a Set-Cookie header.
     *
     * @param ResponseInterface $response Outgoing HTTP response.
     * @param Cookie            $cookie   Cookie instance to attach.
     *
     * @return ResponseInterface Mutated response with Set-Cookie header.
     */
    public function setCookie(ResponseInterface $response, Cookie $cookie): ResponseInterface;

    /**
     * Attaches an expired Cookie to the Response to instruct the client browser to delete it.
     *
     * @param ResponseInterface $response Outgoing HTTP response.
     * @param string            $name     Cookie name to expire.
     * @param string            $path     Cookie path scope.
     * @param string|null       $domain   Domain scope.
     *
     * @return ResponseInterface Mutated response with deletion Set-Cookie header.
     */
    public function expireCookie(
        ResponseInterface $response,
        string $name,
        string $path = '/',
        ?string $domain = null,
    ): ResponseInterface;
}
