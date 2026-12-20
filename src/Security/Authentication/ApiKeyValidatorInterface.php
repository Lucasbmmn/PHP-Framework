<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication;

use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;

/**
 * Contract for validating API Key credentials and resolving associated user identities.
 */
interface ApiKeyValidatorInterface
{
    /**
     * Validates an API Key string and returns the associated identity.
     *
     * @param string $apiKey Plain API key string extracted from the request header.
     *
     * @return IdentityInterface Authenticated user or service identity.
     *
     * @throws UnauthorizedException If the API Key is invalid or missing.
     */
    public function validateApiKey(string $apiKey): IdentityInterface;
}
