<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Cookie\Formatter;

use DateTimeZone;
use Lucasbmmn\Framework\Presentation\Cookie\Cookie;
use Override;

/**
 * Formatter generating RFC 6265 compliant Set-Cookie header strings with GMT expiration formatting.
 *
 * @see https://datatracker.ietf.org/doc/html/draft-ietf-httpbis-rfc6265bis RFC 6265bis: Cookies: HTTP State Management Mechanism.
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie MDN: Set-Cookie Header.
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html#cookies-attributes OWASP: Cookie Security Attributes.
 */
final readonly class SetCookieFormatter implements SetCookieFormatterInterface
{
    private DateTimeZone $utcTimeZone;

    /**
     * Initializes UTC timezone for GMT date formatting.
     */
    public function __construct()
    {
        $this->utcTimeZone = new DateTimeZone('UTC');
    }

    #[Override]
    public function format(Cookie $cookie): string
    {
        $parts = [
            urlencode($cookie->getName()) . '=' . urlencode($cookie->getValue()),
        ];

        if ($cookie->getExpires() !== null) {
            $utcDate = $cookie->getExpires()->setTimezone($this->utcTimeZone);
            $parts[] = 'Expires=' . $utcDate->format('D, d M Y H:i:s \G\M\T');
        }

        if ($cookie->getMaxAge() !== null) {
            $parts[] = 'Max-Age=' . $cookie->getMaxAge();
        }

        if ($cookie->getPath() !== '') {
            $parts[] = 'Path=' . $cookie->getPath();
        }

        if ($cookie->getDomain() !== null && $cookie->getDomain() !== '') {
            $parts[] = 'Domain=' . $cookie->getDomain();
        }

        if ($cookie->isSecure()) {
            $parts[] = 'Secure';
        }

        if ($cookie->isHttpOnly()) {
            $parts[] = 'HttpOnly';
        }

        $parts[] = 'SameSite=' . $cookie->getSameSite()->value;

        if ($cookie->isPartitioned()) {
            $parts[] = 'Partitioned';
        }

        return implode('; ', $parts);
    }
}
