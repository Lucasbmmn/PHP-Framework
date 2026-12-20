<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication;

use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Security\Authentication\Property\BearerAuthProperties;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Authenticates requests using a Bearer token supplied in the HTTP Authorization header.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc6750 RFC 6750: The OAuth 2.0 Authorization Framework: Bearer Token Usage.
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Authorization MDN: Authorization Header.
 */
final readonly class BearerTokenAuthenticator implements AuthenticatorInterface
{
    /**
     * @param BearerTokenValidatorInterface $validator  Validator instance for verifying bearer tokens.
     * @param BearerAuthProperties          $properties Bearer authentication configuration properties.
     */
    public function __construct(
        private BearerTokenValidatorInterface $validator,
        private BearerAuthProperties $properties,
    ) {}

    #[Override]
    public function supports(ServerRequestInterface $request): bool
    {
        if (!$this->properties->isEnabled()) {
            return false;
        }

        $authHeader = $request->getHeaderLine('Authorization');
        if ($authHeader === '') {
            return false;
        }

        return $authHeader
                |> trim(...)
                |> strtolower(...)
                |> (static fn ($x) => str_starts_with($x, 'bearer'));
    }

    /**
     * @throws UnauthorizedException When bearer token authentication is disabled, header is missing/malformed, or token is invalid.
     */
    #[Override]
    public function authenticate(ServerRequestInterface $request): IdentityInterface
    {
        if (!$this->properties->isEnabled()) {
            throw new UnauthorizedException('Bearer token authentication is disabled.');
        }

        $authHeader = $request->getHeaderLine('Authorization');
        if ($authHeader === '') {
            throw new UnauthorizedException('Missing or invalid Authorization header.');
        }

        if (preg_match('/^Bearer(?:\s+(.*))?$/i', $authHeader, $matches) !== 1) {
            throw new UnauthorizedException('Missing or invalid Authorization header.');
        }

        $token = trim($matches[1] ?? '');
        if ($token === '') {
            throw new UnauthorizedException('Missing authentication token.');
        }

        return $this->validator->validateToken($token);
    }
}
