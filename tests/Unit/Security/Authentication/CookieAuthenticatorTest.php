<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authentication;

use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Security\Authentication\CookieAuthenticator;
use Lucasbmmn\Framework\Security\Authentication\CookieValidatorInterface;
use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use Lucasbmmn\Framework\Security\Authentication\Property\CookieAuthProperties;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CookieAuthenticatorTest extends TestCase
{
    private IdentityInterface $dummyIdentity;

    #[Override]
    protected function setUp(): void
    {
        $this->dummyIdentity = new class implements IdentityInterface {
            #[Override]
            public function getIdentifier(): string
            {
                return 'session-user-456';
            }

            #[Override]
            public function getRoles(): array
            {
                return ['ROLE_USER'];
            }
        };
    }

    /**
     * @param array<string, mixed> $cookies
     */
    #[DataProvider('validCookieProvider')]
    public function testAuthenticateSuccessWithCookie(string $cookieName, array $cookies, string $expectedValidatedCookie): void
    {
        $validator = $this->createMock(CookieValidatorInterface::class);
        $validator->expects(self::once())
            ->method('validateCookie')
            ->with($expectedValidatedCookie)
            ->willReturn($this->dummyIdentity);

        $authenticator = new CookieAuthenticator($validator, new CookieAuthProperties($cookieName, enabled: true));
        $request = new ServerRequest('GET', '/api/resource')
            ->withCookieParams($cookies);

        $identity = $authenticator->authenticate($request);

        self::assertSame($this->dummyIdentity, $identity);
        self::assertSame('session-user-456', $identity->getIdentifier());
        self::assertSame(['ROLE_USER'], $identity->getRoles());
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: string}>
     */
    public static function validCookieProvider(): iterable
    {
        return [
            'exact cookie' => ['access_token', ['access_token' => 'session-cookie-value'], 'session-cookie-value'],
            'custom cookie name' => ['my_session', ['my_session' => 'custom-session-123'], 'custom-session-123'],
            'jwt session cookie' => ['jwt_token', ['jwt_token' => 'header.payload.signature'], 'header.payload.signature'],
        ];
    }

    /**
     * @param array<string, mixed> $cookies
     */
    #[DataProvider('invalidOrMissingCookieProvider')]
    public function testAuthenticateMissingOrInvalidCookieThrowsUnauthorizedException(string $cookieName, array $cookies): void
    {
        $validator = $this->createMock(CookieValidatorInterface::class);
        $validator->expects(self::never())->method('validateCookie');

        $authenticator = new CookieAuthenticator($validator, new CookieAuthProperties($cookieName, enabled: true));
        $request = new ServerRequest('GET', '/api/resource')
            ->withCookieParams($cookies);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs("Missing authentication cookie '$cookieName'.");

        $authenticator->authenticate($request);
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>}>
     */
    public static function invalidOrMissingCookieProvider(): iterable
    {
        return [
            'completely missing cookie' => ['access_token', []],
            'different cookie present' => ['access_token', ['other_cookie' => 'val']],
            'empty cookie string' => ['access_token', ['access_token' => '']],
            'non-string array cookie' => ['access_token', ['access_token' => ['nested_val']]],
        ];
    }

    public function testAuthenticateInvalidCookiePropagatesUnauthorizedException(): void
    {
        $validator = $this->createMock(CookieValidatorInterface::class);
        $validator->expects(self::once())
            ->method('validateCookie')
            ->with('expired-session')
            ->willThrowException(new UnauthorizedException('Session expired.'));

        $authenticator = new CookieAuthenticator($validator, new CookieAuthProperties('session_id', enabled: true));
        $request = new ServerRequest('GET', '/api/resource')
            ->withCookieParams(['session_id' => 'expired-session']);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs('Session expired.');

        $authenticator->authenticate($request);
    }

    public function testAuthenticateWhenDisabledThrowsUnauthorizedException(): void
    {
        $validator = self::createStub(CookieValidatorInterface::class);
        $props = new CookieAuthProperties('session_id', enabled: false);
        $authenticator = new CookieAuthenticator($validator, $props);

        $request = new ServerRequest('GET', '/api/resource')
            ->withCookieParams(['session_id' => 'valid-cookie']);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs('Cookie authentication is disabled.');

        $authenticator->authenticate($request);
    }
}
