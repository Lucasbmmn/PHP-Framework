<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication;

use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Security\Authentication\Property\CookieAuthProperties;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Authenticates requests using a security token or session ID retrieved from HTTP cookies.
 *
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html#cookies-attributes OWASP: Cookie Security Attributes.
 */
final readonly class CookieAuthenticator implements AuthenticatorInterface
{
    /**
     * @param CookieValidatorInterface $validator  Validator instance for verifying cookie tokens.
     * @param CookieAuthProperties     $properties Cookie authentication configuration properties.
     */
    public function __construct(
        private CookieValidatorInterface $validator,
        private CookieAuthProperties $properties,
    ) {}

    #[Override]
    public function supports(ServerRequestInterface $request): bool
    {
        if (!$this->properties->isEnabled()) {
            return false;
        }

        $cookieName = $this->properties->getName();
        $cookies = $request->getCookieParams();
        $value = $cookies[$cookieName] ?? null;

        return is_string($value) && trim($value) !== '';
    }

    #[Override]
    public function authenticate(ServerRequestInterface $request): IdentityInterface
    {
        if (!$this->properties->isEnabled()) {
            throw new UnauthorizedException('Cookie authentication is disabled.');
        }

        $cookieName = $this->properties->getName();
        $cookies = $request->getCookieParams();
        $value = $cookies[$cookieName] ?? null;

        if (!is_string($value) || trim($value) === '') {
            throw new UnauthorizedException("Missing authentication cookie '$cookieName'.");
        }

        return $this->validator->validateCookie($value);
    }
}
