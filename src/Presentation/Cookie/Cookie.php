<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Cookie;

use DateTimeImmutable;

/**
 * Immutable HTTP Cookie representation compliant with RFC 6265bis, OWASP security recommendations, and CHIPS partitioning.
 *
 * Provides defaults for security-critical flags: HttpOnly, Secure, and SameSite=Lax.
 *
 * @see https://datatracker.ietf.org/doc/html/draft-ietf-httpbis-rfc6265bis RFC 6265bis: Cookies: HTTP State Management Mechanism.
 * @see https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie MDN: Set-Cookie Header.
 * @see https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html#cookies-attributes OWASP: Cookie Security Attributes.
 */
final readonly class Cookie
{
    /**
     * @param string                 $name        Cookie name.
     * @param string                 $value       Cookie value (raw string).
     * @param DateTimeImmutable|null $expires     Absolute expiration date and time.
     * @param int|null               $maxAge      Max-Age lifetime in seconds.
     * @param string                 $path        Cookie path scope (defaults to '/').
     * @param string|null            $domain      Domain scope restriction.
     * @param bool                   $secure      Whether transmitted only over secure HTTPS connections.
     * @param bool                   $httpOnly    Whether inaccessible to client JavaScript.
     * @param SameSite               $sameSite    SameSite policy flag.
     * @param bool                   $partitioned Whether the cookie uses Partitioned storage (CHIPS).
     */
    public function __construct(
        private string $name,
        private string $value = '',
        private ?DateTimeImmutable $expires = null,
        private ?int $maxAge = null,
        private string $path = '/',
        private ?string $domain = null,
        private bool $secure = true,
        private bool $httpOnly = true,
        private SameSite $sameSite = SameSite::Lax,
        private bool $partitioned = false,
    ) {}

    /**
     * Creates a pre-expired cookie instance instructing the client browser to immediately purge it.
     *
     * @param string      $name   Cookie name to expire.
     * @param string      $path   Cookie path scope.
     * @param string|null $domain Domain scope.
     *
     * @return self New pre-expired Cookie instance.
     */
    public static function expired(string $name, string $path = '/', ?string $domain = null): self
    {
        return new self(
            name: $name,
            value: '',
            expires: new DateTimeImmutable('1970-01-01 00:00:00 UTC'),
            maxAge: 0,
            path: $path,
            domain: $domain,
        );
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getExpires(): ?DateTimeImmutable
    {
        return $this->expires;
    }

    public function getMaxAge(): ?int
    {
        return $this->maxAge;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getDomain(): ?string
    {
        return $this->domain;
    }

    public function isSecure(): bool
    {
        return $this->secure;
    }

    public function isHttpOnly(): bool
    {
        return $this->httpOnly;
    }

    public function getSameSite(): SameSite
    {
        return $this->sameSite;
    }

    public function isPartitioned(): bool
    {
        return $this->partitioned;
    }

    /**
     * Returns a clone of this cookie with an updated value.
     *
     * @param string $value New cookie value.
     *
     * @return self Cloned cookie instance.
     */
    public function withValue(string $value): self
    {
        return clone ($this, ['value' => $value]);
    }

    /**
     * Returns a clone of this cookie with an updated expiration time.
     *
     * @param DateTimeImmutable|null $expires New expiration date or null.
     *
     * @return self Cloned cookie instance.
     */
    public function withExpires(?DateTimeImmutable $expires): self
    {
        return clone ($this, ['expires' => $expires]);
    }

    /**
     * Returns a clone of this cookie with an updated Max-Age lifetime.
     *
     * @param int|null $maxAge Max-Age in seconds or null.
     *
     * @return self Cloned cookie instance.
     */
    public function withMaxAge(?int $maxAge): self
    {
        return clone ($this, ['maxAge' => $maxAge]);
    }

    /**
     * Returns a clone of this cookie with an updated path scope.
     *
     * @param string $path Path scope.
     *
     * @return self Cloned cookie instance.
     */
    public function withPath(string $path): self
    {
        return clone ($this, ['path' => $path]);
    }

    /**
     * Returns a clone of this cookie with an updated domain scope.
     *
     * @param string|null $domain Domain scope or null.
     *
     * @return self Cloned cookie instance.
     */
    public function withDomain(?string $domain): self
    {
        return clone ($this, ['domain' => $domain]);
    }

    /**
     * Returns a clone of this cookie with an updated Secure flag.
     *
     * @param bool $secure Whether cookie is restricted to HTTPS.
     *
     * @return self Cloned cookie instance.
     */
    public function withSecure(bool $secure): self
    {
        return clone ($this, ['secure' => $secure]);
    }

    /**
     * Returns a clone of this cookie with an updated HttpOnly flag.
     *
     * @param bool $httpOnly Whether cookie is inaccessible to JavaScript.
     *
     * @return self Cloned cookie instance.
     */
    public function withHttpOnly(bool $httpOnly): self
    {
        return clone ($this, ['httpOnly' => $httpOnly]);
    }

    /**
     * Returns a clone of this cookie with an updated SameSite policy.
     *
     * @param SameSite $sameSite New SameSite policy.
     *
     * @return self Cloned cookie instance.
     */
    public function withSameSite(SameSite $sameSite): self
    {
        return clone ($this, ['sameSite' => $sameSite]);
    }

    /**
     * Returns a clone of this cookie with an updated Partitioned flag.
     *
     * @param bool $partitioned Whether cookie uses CHIPS partitioned storage.
     *
     * @return self Cloned cookie instance.
     */
    public function withPartitioned(bool $partitioned): self
    {
        return clone ($this, ['partitioned' => $partitioned]);
    }
}
