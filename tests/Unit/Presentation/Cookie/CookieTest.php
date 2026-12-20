<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Cookie;

use DateTimeImmutable;
use Lucasbmmn\Framework\Presentation\Cookie\Cookie;
use Lucasbmmn\Framework\Presentation\Cookie\SameSite;
use PHPUnit\Framework\TestCase;

final class CookieTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $cookie = new Cookie('session_id', 'abc123xyz');

        self::assertSame('session_id', $cookie->getName());
        self::assertSame('abc123xyz', $cookie->getValue());
        self::assertNull($cookie->getExpires());
        self::assertNull($cookie->getMaxAge());
        self::assertSame('/', $cookie->getPath());
        self::assertNull($cookie->getDomain());
        self::assertTrue($cookie->isSecure());
        self::assertTrue($cookie->isHttpOnly());
        self::assertSame(SameSite::Lax, $cookie->getSameSite());
        self::assertFalse($cookie->isPartitioned());
    }

    public function testCustomValues(): void
    {
        $expires = new DateTimeImmutable('2030-01-01 00:00:00 UTC');
        $cookie = new Cookie(
            name: 'custom_cookie',
            value: 'custom_val',
            expires: $expires,
            maxAge: 3600,
            path: '/admin',
            domain: 'example.com',
            secure: false,
            httpOnly: false,
            sameSite: SameSite::Strict,
            partitioned: true,
        );

        self::assertSame('custom_cookie', $cookie->getName());
        self::assertSame('custom_val', $cookie->getValue());
        self::assertSame($expires, $cookie->getExpires());
        self::assertSame(3600, $cookie->getMaxAge());
        self::assertSame('/admin', $cookie->getPath());
        self::assertSame('example.com', $cookie->getDomain());
        self::assertFalse($cookie->isSecure());
        self::assertFalse($cookie->isHttpOnly());
        self::assertSame(SameSite::Strict, $cookie->getSameSite());
        self::assertTrue($cookie->isPartitioned());
    }

    public function testImmutableWithMutators(): void
    {
        $original = new Cookie('test', 'initial');
        $expires = new DateTimeImmutable('+1 day');

        $modified = $original
            ->withValue('updated')
            ->withExpires($expires)
            ->withMaxAge(7200)
            ->withPath('/api')
            ->withDomain('api.example.com')
            ->withSecure(false)
            ->withHttpOnly(false)
            ->withSameSite(SameSite::None)
            ->withPartitioned(true);

        self::assertNotSame($original, $modified);
        self::assertSame('initial', $original->getValue());
        self::assertSame('/', $original->getPath());

        self::assertSame('updated', $modified->getValue());
        self::assertSame($expires, $modified->getExpires());
        self::assertSame(7200, $modified->getMaxAge());
        self::assertSame('/api', $modified->getPath());
        self::assertSame('api.example.com', $modified->getDomain());
        self::assertFalse($modified->isSecure());
        self::assertFalse($modified->isHttpOnly());
        self::assertSame(SameSite::None, $modified->getSameSite());
        self::assertTrue($modified->isPartitioned());
    }

    public function testExpiredStaticHelper(): void
    {
        $expired = Cookie::expired('session_token', '/auth', '.example.com');

        self::assertSame('session_token', $expired->getName());
        self::assertSame('', $expired->getValue());
        self::assertSame(0, $expired->getMaxAge());
        self::assertSame('1970-01-01 00:00:00', $expired->getExpires()?->format('Y-m-d H:i:s'));
        self::assertSame('/auth', $expired->getPath());
        self::assertSame('.example.com', $expired->getDomain());
        self::assertTrue($expired->isSecure());
        self::assertTrue($expired->isHttpOnly());
    }
}
