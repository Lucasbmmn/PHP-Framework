<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Cookie\Formatter;

use DateTimeImmutable;
use DateTimeZone;
use Lucasbmmn\Framework\Presentation\Cookie\Cookie;
use Lucasbmmn\Framework\Presentation\Cookie\Formatter\SetCookieFormatter;
use Lucasbmmn\Framework\Presentation\Cookie\SameSite;
use Override;
use PHPUnit\Framework\TestCase;

final class SetCookieFormatterTest extends TestCase
{
    private SetCookieFormatter $formatter;

    #[Override]
    protected function setUp(): void
    {
        $this->formatter = new SetCookieFormatter();
    }

    public function testFormatMinimalCookie(): void
    {
        $cookie = new Cookie(
            name: 'session_id',
            value: 'secret123',
            path: '/',
            secure: true,
            httpOnly: true,
            sameSite: SameSite::Lax,
        );

        $header = $this->formatter->format($cookie);
        self::assertSame('session_id=secret123; Path=/; Secure; HttpOnly; SameSite=Lax', $header);
    }

    public function testFormatFullCookieWithExpiresAndMaxAge(): void
    {
        $expires = new DateTimeImmutable('2030-05-15 12:30:00', new DateTimeZone('UTC'));

        $cookie = new Cookie(
            name: 'pref',
            value: 'dark mode',
            expires: $expires,
            maxAge: 3600,
            path: '/dashboard',
            domain: '.example.com',
            secure: true,
            httpOnly: false,
            sameSite: SameSite::Strict,
            partitioned: true,
        );

        $header = $this->formatter->format($cookie);
        $expected = 'pref=dark+mode; Expires=Wed, 15 May 2030 12:30:00 GMT; Max-Age=3600; Path=/dashboard; Domain=.example.com; Secure; SameSite=Strict; Partitioned';

        self::assertSame($expected, $header);
    }

    public function testFormatConvertsNonUtcExpiresToUtc(): void
    {
        // 14:30 in +02:00 is 12:30 in UTC
        $expires = new DateTimeImmutable('2030-05-15 14:30:00', new DateTimeZone('+02:00'));

        $cookie = new Cookie(
            name: 'token',
            value: 'xyz',
            expires: $expires,
        );

        $header = $this->formatter->format($cookie);
        self::assertStringContainsString('Expires=Wed, 15 May 2030 12:30:00 GMT', $header);
    }

    public function testFormatUrlEncodesSpecialCharactersInNameAndValue(): void
    {
        $cookie = new Cookie(
            name: 'user@data',
            value: 'a=b; c, d',
        );

        $header = $this->formatter->format($cookie);
        self::assertStringStartsWith('user%40data=a%3Db%3B+c%2C+d;', $header);
    }

    public function testFormatEmptyValueForDeletedCookie(): void
    {
        $cookie = new Cookie(
            name: 'remember_me',
            value: '',
            expires: new DateTimeImmutable('1970-01-01 00:00:00 UTC'),
            maxAge: 0,
        );

        $header = $this->formatter->format($cookie);
        self::assertStringStartsWith('remember_me=; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Max-Age=0;', $header);
    }
}
