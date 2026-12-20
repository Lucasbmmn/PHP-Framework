<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Cookie\Formatter;

use Lucasbmmn\Framework\Presentation\Cookie\Cookie;

/**
 * Contract for serializing a Cookie value object into an RFC 6265 Set-Cookie header string.
 *
 * @see https://datatracker.ietf.org/doc/html/draft-ietf-httpbis-rfc6265bis RFC 6265bis: Cookies: HTTP State Management Mechanism.
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie MDN: Set-Cookie Header.
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html#cookies-attributes OWASP: Cookie Security Attributes.
 */
interface SetCookieFormatterInterface
{
    /**
     * Formats a Cookie instance into an RFC 6265 compliant Set-Cookie header string.
     *
     * @param Cookie $cookie Cookie instance to format.
     *
     * @return string Serialized Set-Cookie header value.
     */
    public function format(Cookie $cookie): string;
}
