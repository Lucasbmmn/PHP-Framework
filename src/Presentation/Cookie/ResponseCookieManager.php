<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Cookie;

use Lucasbmmn\Framework\Presentation\Cookie\Formatter\SetCookieFormatterInterface;
use Override;
use Psr\Http\Message\ResponseInterface;

/**
 * Manages setting and expiring cookies on PSR-7 HTTP responses.
 *
 * @see https://datatracker.ietf.org/doc/html/draft-ietf-httpbis-rfc6265bis RFC 6265bis: Cookies: HTTP State Management Mechanism.
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie MDN: Set-Cookie Header.
 */
final readonly class ResponseCookieManager implements ResponseCookieManagerInterface
{
    /**
     * @param SetCookieFormatterInterface $formatter Formatter transforming Cookie objects into RFC 6265 strings.
     */
    public function __construct(
        private SetCookieFormatterInterface $formatter,
    ) {}

    #[Override]
    public function setCookie(ResponseInterface $response, Cookie $cookie): ResponseInterface
    {
        $header = $this->formatter->format($cookie);

        return $response->withAddedHeader('Set-Cookie', $header);
    }

    #[Override]
    public function expireCookie(
        ResponseInterface $response,
        string $name,
        string $path = '/',
        ?string $domain = null,
    ): ResponseInterface {
        $expiredCookie = Cookie::expired($name, $path, $domain);

        return $this->setCookie($response, $expiredCookie);
    }
}
