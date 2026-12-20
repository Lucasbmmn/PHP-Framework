<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for HTTP Bearer token authentication.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc6750 RFC 6750: The OAuth 2.0 Authorization Framework: Bearer Token Usage.
 */
#[Property('security.auth.bearer')]
final readonly class BearerAuthProperties
{
    /**
     * @param bool $enabled Whether Bearer token authentication is enabled.
     */
    public function __construct(
        private bool $enabled = false,
    ) {}

    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}
