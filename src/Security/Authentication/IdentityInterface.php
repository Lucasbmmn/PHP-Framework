<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication;

/**
 * Represents the authenticated principal (user, service, or client identity) within the security context.
 */
interface IdentityInterface
{
    /**
     * Returns the unique identifier of the authenticated user or token.
     */
    public function getIdentifier(): int|string;

    /**
     * Returns the security roles or permissions assigned to this identity.
     *
     * @return list<string>
     */
    public function getRoles(): array;
}
