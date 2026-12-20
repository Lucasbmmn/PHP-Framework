<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication;

use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;

/**
 * Contract for validating HTTP Bearer tokens and resolving associated user identities.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc6750 RFC 6750: The OAuth 2.0 Authorization Framework: Bearer Token Usage.
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Authorization MDN: Authorization Header.
 */
interface BearerTokenValidatorInterface
{
    /**
     * Validates a bearer token string and returns the associated user identity.
     *
     * @param string $token Plain bearer token extracted from the Authorization header.
     *
     * @return IdentityInterface Authenticated user identity.
     *
     * @throws UnauthorizedException If the token is invalid, expired, or malformed.
     */
    public function validateToken(string $token): IdentityInterface;
}
