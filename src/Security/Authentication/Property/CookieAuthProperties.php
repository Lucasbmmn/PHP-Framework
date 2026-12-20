<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for cookie-based authentication.
 *
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html#cookies-attributes OWASP: Cookie Security Attributes.
 */
#[Property('security.auth.cookie')]
final readonly class CookieAuthProperties
{
    /**
     * @param string $name    Cookie name containing the authentication token.
     * @param bool   $enabled Whether cookie authentication is enabled.
     */
    public function __construct(
        private string $name = 'access_token',
        private bool $enabled = false,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}
