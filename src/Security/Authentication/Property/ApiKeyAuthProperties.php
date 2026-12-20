<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for HTTP API Key authentication.
 */
#[Property('security.auth.api_key')]
final readonly class ApiKeyAuthProperties
{
    /**
     * @param string $headerName Header name containing the API key.
     * @param bool   $enabled    Whether API key authentication is enabled.
     */
    public function __construct(
        private string $headerName = 'X-API-Key',
        private bool $enabled = false,
    ) {}

    public function getHeaderName(): string
    {
        return $this->headerName;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}
