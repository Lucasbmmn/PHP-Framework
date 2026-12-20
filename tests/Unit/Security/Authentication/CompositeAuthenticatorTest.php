<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authentication;

use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Security\Authentication\AuthenticatorInterface;
use Lucasbmmn\Framework\Security\Authentication\CompositeAuthenticator;
use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class CompositeAuthenticatorTest extends TestCase
{
    private IdentityInterface $dummyIdentity;
    private LoggerInterface $logger;

    #[Override]
    protected function setUp(): void
    {
        $this->logger = new NullLogger();
        $this->dummyIdentity = new class implements IdentityInterface {
            #[Override]
            public function getIdentifier(): string
            {
                return 'auth-id-789';
            }

            #[Override]
            public function getRoles(): array
            {
                return ['ROLE_USER'];
            }
        };
    }

    public function testAuthenticateReturnsFirstSuccessfulAuthenticator(): void
    {
        $auth1 = $this->createMock(AuthenticatorInterface::class);
        $auth2 = $this->createMock(AuthenticatorInterface::class);

        $request = new ServerRequest('GET', '/api/resource');

        $auth1->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(true);

        $auth1->expects(self::once())
            ->method('authenticate')
            ->with($request)
            ->willReturn($this->dummyIdentity);

        $auth2->expects(self::never())
            ->method('supports');

        $auth2->expects(self::never())
            ->method('authenticate');

        $composite = new CompositeAuthenticator([$auth1, $auth2], $this->logger);
        $identity = $composite->authenticate($request);

        self::assertSame($this->dummyIdentity, $identity);
    }

    public function testAuthenticateFallsThroughWhenFirstAuthenticatorThrowsUnauthorizedException(): void
    {
        $auth1 = $this->createMock(AuthenticatorInterface::class);
        $auth2 = $this->createMock(AuthenticatorInterface::class);

        $request = new ServerRequest('GET', '/api/resource');

        $auth1->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(true);

        $auth1->expects(self::once())
            ->method('authenticate')
            ->with($request)
            ->willThrowException(new UnauthorizedException('Bearer token missing.'));

        $auth2->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(true);

        $auth2->expects(self::once())
            ->method('authenticate')
            ->with($request)
            ->willReturn($this->dummyIdentity);

        $composite = new CompositeAuthenticator([$auth1, $auth2], $this->logger);
        $identity = $composite->authenticate($request);

        self::assertSame($this->dummyIdentity, $identity);
    }

    public function testAuthenticateThrowsUnauthorizedExceptionWhenAllAuthenticatorsFail(): void
    {
        $auth1 = $this->createMock(AuthenticatorInterface::class);
        $auth2 = $this->createMock(AuthenticatorInterface::class);

        $request = new ServerRequest('GET', '/api/resource');

        $auth1->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(true);

        $auth1->expects(self::once())
            ->method('authenticate')
            ->with($request)
            ->willThrowException(new UnauthorizedException('Bearer token missing.'));

        $auth2->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(true);

        $auth2->expects(self::once())
            ->method('authenticate')
            ->with($request)
            ->willThrowException(new UnauthorizedException('Cookie missing.'));

        $composite = new CompositeAuthenticator([$auth1, $auth2], $this->logger);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs('Authentication failed: No valid credentials provided.');

        $composite->authenticate($request);
    }

    public function testAuthenticateSkipsUnsupportedAuthenticators(): void
    {
        $auth1 = $this->createMock(AuthenticatorInterface::class);
        $auth2 = $this->createMock(AuthenticatorInterface::class);

        $request = new ServerRequest('GET', '/api/resource');

        $auth1->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(false);

        $auth1->expects(self::never())
            ->method('authenticate');

        $auth2->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(true);

        $auth2->expects(self::once())
            ->method('authenticate')
            ->with($request)
            ->willReturn($this->dummyIdentity);

        $composite = new CompositeAuthenticator([$auth1, $auth2], $this->logger);
        $identity = $composite->authenticate($request);

        self::assertSame($this->dummyIdentity, $identity);
    }

    public function testSupportsReturnsTrueWhenAtLeastOneAuthenticatorSupportsRequest(): void
    {
        $auth1 = $this->createMock(AuthenticatorInterface::class);
        $auth2 = $this->createMock(AuthenticatorInterface::class);

        $request = new ServerRequest('GET', '/api/resource');

        $auth1->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(false);

        $auth2->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(true);

        $composite = new CompositeAuthenticator([$auth1, $auth2], $this->logger);

        self::assertTrue($composite->supports($request));
    }

    public function testSupportsReturnsFalseWhenNoAuthenticatorSupportsRequest(): void
    {
        $auth1 = $this->createMock(AuthenticatorInterface::class);
        $auth2 = $this->createMock(AuthenticatorInterface::class);

        $request = new ServerRequest('GET', '/api/resource');

        $auth1->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(false);

        $auth2->expects(self::once())
            ->method('supports')
            ->with($request)
            ->willReturn(false);

        $composite = new CompositeAuthenticator([$auth1, $auth2], $this->logger);

        self::assertFalse($composite->supports($request));
    }

    public function testAuthenticateWithEmptyAuthenticatorsListThrowsUnauthorizedException(): void
    {
        $request = new ServerRequest('GET', '/api/resource');
        $composite = new CompositeAuthenticator([], $this->logger);

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs('Authentication failed: No valid credentials provided.');

        $composite->authenticate($request);
    }

    public function testAuthenticateWithCustomFailureMessage(): void
    {
        $request = new ServerRequest('GET', '/api/resource');
        $composite = new CompositeAuthenticator([], $this->logger, failureMessage: 'Custom auth failed.');

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs('Custom auth failed.');

        $composite->authenticate($request);
    }

    public function testGetAuthenticatorsReturnsList(): void
    {
        $auth1 = self::createStub(AuthenticatorInterface::class);
        $auth2 = self::createStub(AuthenticatorInterface::class);

        $composite = new CompositeAuthenticator([$auth1, $auth2], $this->logger);

        self::assertSame([$auth1, $auth2], $composite->getAuthenticators());
    }

    public function testWithAuthenticatorAppendsNewAuthenticator(): void
    {
        $auth1 = self::createStub(AuthenticatorInterface::class);
        $auth2 = self::createStub(AuthenticatorInterface::class);

        $composite1 = new CompositeAuthenticator([$auth1], $this->logger);
        $composite2 = $composite1->withAuthenticator($auth2);

        self::assertSame([$auth1], $composite1->getAuthenticators());
        self::assertSame([$auth1, $auth2], $composite2->getAuthenticators());
    }
}
