<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Cookie;

use GuzzleHttp\Psr7\Response;
use Lucasbmmn\Framework\Presentation\Cookie\Cookie;
use Lucasbmmn\Framework\Presentation\Cookie\Formatter\SetCookieFormatterInterface;
use Lucasbmmn\Framework\Presentation\Cookie\ResponseCookieManager;
use PHPUnit\Framework\TestCase;

final class ResponseCookieManagerTest extends TestCase
{
    public function testSetCookieAppendsSetCookieHeader(): void
    {
        $formatter = $this->createMock(SetCookieFormatterInterface::class);

        $cookie = new Cookie('test', 'value');
        $formatter->expects(self::once())
            ->method('format')
            ->with($cookie)
            ->willReturn('test=value; Path=/; Secure; HttpOnly; SameSite=Lax');

        $manager = new ResponseCookieManager($formatter);

        $initialResponse = new Response(200);
        $updatedResponse = $manager->setCookie($initialResponse, $cookie);

        self::assertNotSame($initialResponse, $updatedResponse);
        self::assertSame(
            ['test=value; Path=/; Secure; HttpOnly; SameSite=Lax'],
            $updatedResponse->getHeader('Set-Cookie'),
        );
    }

    public function testSetCookiePreservesExistingSetCookieHeaders(): void
    {
        $formatter = $this->createMock(SetCookieFormatterInterface::class);

        $cookie = new Cookie('second', 'val2');
        $formatter->expects(self::once())
            ->method('format')
            ->with($cookie)
            ->willReturn('second=val2; Path=/');

        $manager = new ResponseCookieManager($formatter);

        $initialResponse = new Response(200)->withAddedHeader('Set-Cookie', 'first=val1; Path=/');
        $updatedResponse = $manager->setCookie($initialResponse, $cookie);

        self::assertSame(
            ['first=val1; Path=/', 'second=val2; Path=/'],
            $updatedResponse->getHeader('Set-Cookie'),
        );
    }

    public function testExpireCookieFormatsExpiredCookieAndAppendsHeader(): void
    {
        $formatter = $this->createMock(SetCookieFormatterInterface::class);

        $formatter->expects(self::once())
            ->method('format')
            ->with(self::callback(static fn (Cookie $c) => $c->getName() === 'auth_token'
                && $c->getValue() === ''
                && $c->getMaxAge() === 0
                && $c->getPath() === '/api'
                && $c->getDomain() === '.example.com'))
            ->willReturn('auth_token=; Max-Age=0; Path=/api; Domain=.example.com');

        $manager = new ResponseCookieManager($formatter);

        $response = $manager->expireCookie(new Response(200), 'auth_token', '/api', '.example.com');

        self::assertSame(
            ['auth_token=; Max-Age=0; Path=/api; Domain=.example.com'],
            $response->getHeader('Set-Cookie'),
        );
    }
}
