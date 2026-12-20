<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication;

use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Security\Authentication\Property\ApiKeyAuthProperties;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Authenticates requests using an API Key passed in configured request headers.
 */
final readonly class ApiKeyAuthenticator implements AuthenticatorInterface
{
    /**
     * @param ApiKeyValidatorInterface $validator  Validator instance for verifying API keys.
     * @param ApiKeyAuthProperties     $properties Configuration properties for API key authentication.
     */
    public function __construct(
        private ApiKeyValidatorInterface $validator,
        private ApiKeyAuthProperties $properties,
    ) {}

    #[Override]
    public function supports(ServerRequestInterface $request): bool
    {
        if (!$this->properties->isEnabled()) {
            return false;
        }

        $headerName = $this->properties->getHeaderName();
        $apiKey = $request->getHeaderLine($headerName);

        return trim($apiKey) !== '';
    }

    /**
     * @throws UnauthorizedException When API key authentication is disabled, missing, or invalid.
     */
    #[Override]
    public function authenticate(ServerRequestInterface $request): IdentityInterface
    {
        if (!$this->properties->isEnabled()) {
            throw new UnauthorizedException('API Key authentication is disabled.');
        }

        $headerName = $this->properties->getHeaderName();
        $apiKey = $request->getHeaderLine($headerName);

        if (trim($apiKey) === '') {
            throw new UnauthorizedException("Missing authentication header '$headerName'.");
        }

        return $this->validator->validateApiKey(trim($apiKey));
    }
}
