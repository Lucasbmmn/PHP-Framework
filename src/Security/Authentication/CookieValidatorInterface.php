<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication;

use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;

/**
 * Contract for validating authentication cookie values and resolving associated user identities.
 *
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html#cookies-attributes OWASP: Cookie Security Attributes.
 */
interface CookieValidatorInterface
{
    /**
     * Validates a cookie value (session ID, token, etc.) and returns the associated user identity.
     *
     * @param string $cookieValue Raw cookie value containing session ID or access token.
     *
     * @return IdentityInterface Authenticated user identity.
     *
     * @throws UnauthorizedException If the cookie value is invalid or expired.
     */
    public function validateCookie(string $cookieValue): IdentityInterface;
}
