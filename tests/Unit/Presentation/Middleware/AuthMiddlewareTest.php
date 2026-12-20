<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Presentation\Middleware\AuthMiddleware;
use Lucasbmmn\Framework\Presentation\Property\RoutingProperties;
use Lucasbmmn\Framework\Security\Authentication\AuthenticatorInterface;
use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use Lucasbmmn\Framework\Security\Property\SecurityProperties;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

final class AuthMiddlewareTest extends TestCase
{
    private IdentityInterface $dummyIdentity;

    #[Override]
    protected function setUp(): void
    {
        $this->dummyIdentity = new class implements IdentityInterface {
            #[Override]
            public function getIdentifier(): string
            {
                return 'user-1';
            }

            #[Override]
            public function getRoles(): array
            {
                return ['ROLE_USER'];
            }
        };
    }

    public function testProtectedPathSuccessAttachesUser(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willReturn($this->dummyIdentity);

        $securityProps = $this->createSecurityProperties(
            defaultRequired: true,
            whitelist: ['/public/*'],
            blacklist: [],
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties(''),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/api/private/data');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(fn (ServerRequestInterface $req) => $req->getAttribute('auth_identity') === $this->dummyIdentity))
            ->willReturn(new Response(200));

        $response = $middleware->process($request, $handler);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testProtectedPathFailureThrowsUnauthorizedExceptionForApiRequest(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willThrowException(new UnauthorizedException('Missing token.'));

        $securityProps = $this->createSecurityProperties(
            defaultRequired: true,
            whitelist: ['/public/*'],
            blacklist: [],
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties(''),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/api/private/data')
            ->withHeader('Accept', 'application/json');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs('Missing token.');

        $middleware->process($request, $handler);
    }

    public function testProtectedPathFailureRedirectsToLoginUrlForHtmlRequest(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willThrowException(new UnauthorizedException('Missing token.'));

        $securityProps = $this->createSecurityProperties(
            defaultRequired: true,
            whitelist: [],
            blacklist: [],
            redirectUrl: '/auth/login',
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties('/app'),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/admin/dashboard')
            ->withHeader('Accept', 'text/html');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        $response = $middleware->process($request, $handler);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/app/auth/login', $response->getHeaderLine('Location'));
    }

    public function testProtectedPathFailureRedirectsToAbsoluteLoginUrlForHtmlRequest(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willThrowException(new UnauthorizedException('Missing token.'));

        $securityProps = $this->createSecurityProperties(
            defaultRequired: true,
            whitelist: [],
            blacklist: [],
            redirectUrl: 'https://auth.example.com/login',
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties('/app'),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/admin/dashboard')
            ->withHeader('Accept', 'text/html');

        $handler = self::createStub(RequestHandlerInterface::class);
        $response = $middleware->process($request, $handler);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('https://auth.example.com/login', $response->getHeaderLine('Location'));
    }

    public function testProtectedPathFailureRedirectsToRelativeLoginUrlWithoutPathPrefix(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willThrowException(new UnauthorizedException('Missing token.'));

        $securityProps = $this->createSecurityProperties(
            defaultRequired: true,
            whitelist: [],
            blacklist: [],
            redirectUrl: '/login',
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties(''),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/admin/dashboard')
            ->withHeader('Accept', 'text/html');

        $handler = self::createStub(RequestHandlerInterface::class);
        $response = $middleware->process($request, $handler);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/login', $response->getHeaderLine('Location'));
    }

    public function testWhitelistedPathExecutesWithoutEnforcingAuth(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->method('supports')->willReturn(true);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willThrowException(new UnauthorizedException('No auth header'));

        $securityProps = $this->createSecurityProperties(
            defaultRequired: true,
            whitelist: ['/public/*'],
            blacklist: [],
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties(''),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/public/info');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(static fn (ServerRequestInterface $req) => $req->getAttribute('auth_identity') === null))
            ->willReturn(new Response(200));

        $response = $middleware->process($request, $handler);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testOptionalAuthResolvesIdentityForPublicPathWhenTokenProvided(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->method('supports')->willReturn(true);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willReturn($this->dummyIdentity);

        $securityProps = $this->createSecurityProperties(
            defaultRequired: true,
            whitelist: ['/public/*'],
            blacklist: [],
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties(''),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/public/info');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(fn (ServerRequestInterface $req) => $req->getAttribute('auth_identity') === $this->dummyIdentity))
            ->willReturn(new Response(200));

        $response = $middleware->process($request, $handler);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testBlacklistEnforcesAuthWhenDefaultNotRequired(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willThrowException(new UnauthorizedException('Auth required for blacklisted path.'));

        $securityProps = $this->createSecurityProperties(
            defaultRequired: false,
            whitelist: [],
            blacklist: ['/admin/*'],
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties(''),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/admin/settings');
        $handler = self::createStub(RequestHandlerInterface::class);

        $this->expectException(UnauthorizedException::class);
        $middleware->process($request, $handler);
    }

    public function testDefaultNotRequiredAllowsPublicPathWithoutAuthAndSetsNoUser(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->method('supports')->willReturn(true);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willThrowException(new UnauthorizedException('No token provided'));

        $securityProps = $this->createSecurityProperties(
            defaultRequired: false,
            whitelist: [],
            blacklist: ['/admin/*'],
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties(''),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/public/feed');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(static fn (ServerRequestInterface $req) => $req->getAttribute('auth_identity') === null))
            ->willReturn(new Response(200));

        $response = $middleware->process($request, $handler);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testDefaultNotRequiredAttachesUserWhenValidTokenProvided(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->method('supports')->willReturn(true);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willReturn($this->dummyIdentity);

        $securityProps = $this->createSecurityProperties(
            defaultRequired: false,
            whitelist: [],
            blacklist: ['/admin/*'],
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties(''),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/public/feed');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(fn (ServerRequestInterface $req) => $req->getAttribute('auth_identity') === $this->dummyIdentity))
            ->willReturn(new Response(200));

        $response = $middleware->process($request, $handler);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testUnexpectedExceptionFromAuthenticatorRethrown(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects(self::once())
            ->method('authenticate')
            ->willThrowException(new RuntimeException('Database failure during auth lookup'));

        $securityProps = $this->createSecurityProperties(
            defaultRequired: true,
            whitelist: [],
            blacklist: [],
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties(''),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/api/users');
        $handler = self::createStub(RequestHandlerInterface::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Database failure during auth lookup');

        $middleware->process($request, $handler);
    }

    public function testPublicPathSkipsAuthenticationWhenNotSupported(): void
    {
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $authenticator->expects(self::once())
            ->method('supports')
            ->willReturn(false);
        $authenticator->expects(self::never())
            ->method('authenticate');

        $securityProps = $this->createSecurityProperties(
            defaultRequired: false,
            whitelist: [],
            blacklist: ['/admin/*'],
        );

        $middleware = new AuthMiddleware(
            $authenticator,
            $securityProps,
            new HttpFactory(),
            new RoutingProperties(''),
            new NullLogger(),
        );

        $request = new ServerRequest('GET', '/public/anonymous');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())
            ->method('handle')
            ->with(self::callback(static fn (ServerRequestInterface $req) => $req->getAttribute('auth_identity') === null))
            ->willReturn(new Response(200));

        $response = $middleware->process($request, $handler);
        self::assertSame(200, $response->getStatusCode());
    }

    /**
     * Creates a configured SecurityProperties instance for testing.
     *
     * @param bool         $defaultRequired Whether authentication is required by default.
     * @param list<string> $whitelist       List of path patterns exempt from authentication.
     * @param list<string> $blacklist       List of path patterns requiring authentication.
     * @param string|null  $redirectUrl     Optional URL to redirect unauthenticated HTML requests to.
     *
     * @return SecurityProperties Configured security properties instance.
     */
    private function createSecurityProperties(
        bool $defaultRequired = true,
        array $whitelist = [],
        array $blacklist = [],
        ?string $redirectUrl = null,
    ): SecurityProperties {
        return new SecurityProperties(
            defaultRequired: $defaultRequired,
            whitelist: $whitelist,
            blacklist: $blacklist,
            redirectUrl: $redirectUrl,
        );
    }
}
