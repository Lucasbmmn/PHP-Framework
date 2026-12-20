<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authentication;

use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Security\Authentication\BearerTokenAuthenticator;
use Lucasbmmn\Framework\Security\Authentication\BearerTokenValidatorInterface;
use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use Lucasbmmn\Framework\Security\Authentication\Property\BearerAuthProperties;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BearerTokenAuthenticatorTest extends TestCase
{
    private IdentityInterface $dummyIdentity;
    private BearerAuthProperties $defaultProperties;

    #[Override]
    protected function setUp(): void
    {
        $this->dummyIdentity = new class implements IdentityInterface {
            #[Override]
            public function getIdentifier(): int
            {
                return 42;
            }

            #[Override]
            public function getRoles(): array
            {
                return ['ROLE_ADMIN'];
            }
        };
        $this->defaultProperties = new BearerAuthProperties(enabled: true);
    }

    #[DataProvider('validBearerTokenProvider')]
    public function testAuthenticateSuccess(string $headerValue, string $expectedParsedToken): void
    {
        $validator = $this->createMock(BearerTokenValidatorInterface::class);
        $validator->expects(self::once())
            ->method('validateToken')
            ->with($expectedParsedToken)
            ->willReturn($this->dummyIdentity);

        $authenticator = new BearerTokenAuthenticator($validator, $this->defaultProperties);
        $request = new ServerRequest('GET', '/api/resource')
            ->withHeader('Authorization', $headerValue);

        $identity = $authenticator->authenticate($request);

        self::assertSame($this->dummyIdentity, $identity);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function validBearerTokenProvider(): iterable
    {
        return [
            'exact bearer token' => ['Bearer valid-secret-token', 'valid-secret-token'],
            'lowercase bearer scheme' => ['bearer valid-secret-token', 'valid-secret-token'],
            'uppercase bearer scheme' => ['BEARER valid-secret-token', 'valid-secret-token'],
            'bearer token with spaces' => ['Bearer   token-with-spaces   ', 'token-with-spaces'],
        ];
    }

    #[DataProvider('invalidHeaderProvider')]
    public function testAuthenticateInvalidOrMissingHeaderThrowsUnauthorizedException(
        ?string $headerValue,
        string $expectedMessage,
    ): void {
        $validator = $this->createMock(BearerTokenValidatorInterface::class);
        $validator->expects(self::never())->method('validateToken');

        $authenticator = new BearerTokenAuthenticator($validator, $this->defaultProperties);
        $request = new ServerRequest('GET', '/api/resource');

        if ($headerValue !== null) {
            $request = $request->withHeader('Authorization', $headerValue);
        }

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs($expectedMessage);

        $authenticator->authenticate($request);
    }

    /**
     * @return array<string, array{0: string|null, 1: string}>
     */
    public static function invalidHeaderProvider(): iterable
    {
        return [
            'missing Authorization header' => [null, 'Missing or invalid Authorization header.'],
            'empty Authorization header' => ['', 'Missing or invalid Authorization header.'],
            'Basic scheme instead of Bearer' => ['Basic dXNlcjpwYXNz', 'Missing or invalid Authorization header.'],
            'Token scheme without Bearer prefix' => ['Token 12345', 'Missing or invalid Authorization header.'],
            'Bearer scheme only' => ['Bearer', 'Missing authentication token.'],
            'Bearer prefix but empty token' => ['Bearer ', 'Missing authentication token.'],
            'Bearer prefix with whitespace only' => ['Bearer    ', 'Missing authentication token.'],
        ];
    }

    public function testAuthenticateInvalidTokenPropagatesUnauthorizedException(): void
    {
        $validator = $this->createMock(BearerTokenValidatorInterface::class);
        $validator->expects(self::once())
            ->method('validateToken')
            ->with('expired-token')
            ->willThrowException(new UnauthorizedException('Invalid or expired authentication token.'));

        $authenticator = new BearerTokenAuthenticator($validator, $this->defaultProperties);
        $request = new ServerRequest('GET', '/api/resource')
            ->withHeader('Authorization', 'Bearer expired-token');

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs('Invalid or expired authentication token.');

        $authenticator->authenticate($request);
    }

    public function testAuthenticateWhenDisabledThrowsUnauthorizedException(): void
    {
        $validator = self::createStub(BearerTokenValidatorInterface::class);
        $props = new BearerAuthProperties(enabled: false);
        $authenticator = new BearerTokenAuthenticator($validator, $props);

        $request = new ServerRequest('GET', '/api/resource')
            ->withHeader('Authorization', 'Bearer some-token');

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs('Bearer token authentication is disabled.');

        $authenticator->authenticate($request);
    }

    public function testSupportsReturnsTrueWhenHeaderStartsWithBearer(): void
    {
        $validator = self::createStub(BearerTokenValidatorInterface::class);
        $authenticator = new BearerTokenAuthenticator($validator, $this->defaultProperties);

        $request = new ServerRequest('GET', '/api/resource')
            ->withHeader('Authorization', 'Bearer my-secret-token');

        self::assertTrue($authenticator->supports($request));
    }

    public function testSupportsReturnsFalseWhenHeaderDoesNotStartWithBearer(): void
    {
        $validator = self::createStub(BearerTokenValidatorInterface::class);
        $authenticator = new BearerTokenAuthenticator($validator, $this->defaultProperties);

        $request = new ServerRequest('GET', '/api/resource')
            ->withHeader('Authorization', 'Basic dXNlcjpwYXNz');

        self::assertFalse($authenticator->supports($request));
    }

    public function testSupportsReturnsFalseWhenHeaderIsMissingOrEmpty(): void
    {
        $validator = self::createStub(BearerTokenValidatorInterface::class);
        $authenticator = new BearerTokenAuthenticator($validator, $this->defaultProperties);

        $requestMissing = new ServerRequest('GET', '/api/resource');
        self::assertFalse($authenticator->supports($requestMissing));

        $requestEmpty = new ServerRequest('GET', '/api/resource')->withHeader('Authorization', '');
        self::assertFalse($authenticator->supports($requestEmpty));
    }

    public function testSupportsReturnsFalseWhenDisabled(): void
    {
        $validator = self::createStub(BearerTokenValidatorInterface::class);
        $disabledProps = new BearerAuthProperties(enabled: false);
        $authenticator = new BearerTokenAuthenticator($validator, $disabledProps);

        $request = new ServerRequest('GET', '/api/resource')
            ->withHeader('Authorization', 'Bearer my-secret-token');

        self::assertFalse($authenticator->supports($request));
    }
}
