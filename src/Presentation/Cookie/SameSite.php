<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Cookie;

/**
 * SameSite cookie attribute policy options for cross-site request control.
 *
 * @see https://datatracker.ietf.org/doc/html/draft-ietf-httpbis-rfc6265bis RFC 6265bis: Cookies: HTTP State Management Mechanism.
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie#samesitesamesite-value MDN: Set-Cookie SameSite attribute.
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html#samesite-attribute OWASP Session Management: SameSite Attribute.
 */
enum SameSite: string
{
    case Lax = 'Lax';
    case Strict = 'Strict';
    case None = 'None';
}
