<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication;

use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Contract for extracting and verifying credentials from an HTTP request to produce an authenticated identity.
 */
interface AuthenticatorInterface
{
    /**
     * Determines whether this authenticator supports and should be applied to the given request.
     *
     * @param ServerRequestInterface $request Server request instance.
     *
     * @return bool True if the request contains credentials handled by this authenticator, false otherwise.
     */
    public function supports(ServerRequestInterface $request): bool;

    /**
     * Authenticates the incoming server request.
     *
     * @param ServerRequestInterface $request Server request containing authentication credentials.
     *
     * @return IdentityInterface Authenticated user or client identity.
     *
     * @throws UnauthorizedException When authentication fails or credentials are missing.
     */
    public function authenticate(ServerRequestInterface $request): IdentityInterface;
}
