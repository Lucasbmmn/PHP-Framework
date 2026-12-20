<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Root security configuration properties for authentication policies, whitelist/blacklist rules, and redirects.
 */
#[Property('security.auth')]
final readonly class SecurityProperties
{
    /**
     * @param bool         $defaultRequired Whether routes require authentication by default.
     * @param list<string> $whitelist       Route patterns exempt from authentication when defaultRequired is true.
     * @param list<string> $blacklist       Route patterns requiring authentication when defaultRequired is false.
     * @param string|null  $redirectUrl     Target URL to redirect unauthenticated browser requests.
     */
    public function __construct(
        private bool $defaultRequired = true,
        private array $whitelist = [],
        private array $blacklist = [],
        private ?string $redirectUrl = null,
    ) {}

    public function isDefaultRequired(): bool
    {
        return $this->defaultRequired;
    }

    /**
     * @return list<string>
     */
    public function getWhitelist(): array
    {
        return $this->whitelist;
    }

    /**
     * @return list<string>
     */
    public function getBlacklist(): array
    {
        return $this->blacklist;
    }

    public function getRedirectUrl(): ?string
    {
        return $this->redirectUrl;
    }
}
