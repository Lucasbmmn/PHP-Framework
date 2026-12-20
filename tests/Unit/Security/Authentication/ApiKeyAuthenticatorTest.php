<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authentication;

use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Security\Authentication\ApiKeyAuthenticator;
use Lucasbmmn\Framework\Security\Authentication\ApiKeyValidatorInterface;
use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use Lucasbmmn\Framework\Security\Authentication\Property\ApiKeyAuthProperties;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ApiKeyAuthenticatorTest extends TestCase
{
    private IdentityInterface $dummyIdentity;

    #[Override]
    protected function setUp(): void
    {
        $this->dummyIdentity = new class implements IdentityInterface {
            #[Override]
            public function getIdentifier(): string
            {
                return 'api-client-123';
            }

            #[Override]
            public function getRoles(): array
            {
                return ['ROLE_API'];
            }
        };
    }

    #[DataProvider('validApiKeyHeaderProvider')]
    public function testAuthenticateSuccessWithHeaders(string $headerName, string $rawHeaderValue, string $expectedValidatedKey): void
    {
        $validator = $this->createMock(ApiKeyValidatorInterface::class);
        $validator->expects(self::once())
            ->method('validateApiKey')
            ->with($expectedValidatedKey)
            ->willReturn($this->dummyIdentity);

        $authenticator = new ApiKeyAuthenticator($validator, new ApiKeyAuthProperties($headerName, enabled: true));
        $request = new ServerRequest('GET', '/api/resource')
            ->withHeader($headerName, $rawHeaderValue);

        $identity = $authenticator->authenticate($request);

        self::assertSame($this->dummyIdentity, $identity);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function validApiKeyHeaderProvider(): iterable
    {
        return [
            'exact key' => ['X-API-Key', 'secret-api-key-123', 'secret-api-key-123'],
            'key with surrounding spaces' => ['X-API-Key', '  secret-api-key-123  ', 'secret-api-key-123'],
            'custom header lowercase' => ['x-custom-auth', 'custom-key-999', 'custom-key-999'],
        ];
    }

    #[DataProvider('missingOrEmptyHeaderProvider')]
    public function testAuthenticateMissingOrEmptyHeaderThrowsUnauthorizedException(string $configuredHeader, ServerRequest $request): void
    {
        $validator = $this->createMock(ApiKeyValidatorInterface::class);
        $validator->expects(self::never())->method('validateApiKey');

        $authenticator = new ApiKeyAuthenticator($validator, new ApiKeyAuthProperties($configuredHeader, enabled: true));

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs("Missing authentication header '$configuredHeader'.");

        $authenticator->authenticate($request);
    }

    /**
     * @return array<string, array{0: string, 1: ServerRequest}>
     */
    public static function missingOrEmptyHeaderProvider(): iterable
    {
        return [
            'completely missing header' => [
                'X-API-Key',
                new ServerRequest('GET', '/api/resource'),
            ],
            'empty header string' => [
                'X-Custom-Auth',
                new ServerRequest('GET', '/api/resource')->withHeader('X-Custom-Auth', ''),
            ],
            'whitespace-only header string' => [
                'X-API-Key',
                new ServerRequest('GET', '/api/resource')->withHeader('X-API-Key', '   '),
            ],
        ];
    }

    public function testAuthenticateInvalidApiKeyPropagatesUnauthorizedException(): void
    {
        $validator = $this->createMock(ApiKeyValidatorInterface::class);
        $validator->expects(self::once())
            ->method('validateApiKey')
            ->with('invalid-key')
            ->willThrowException(new UnauthorizedException('Invalid API Key.'));

        $authenticator = new ApiKeyAuthenticator($validator, new ApiKeyAuthProperties('X-API-Key', enabled: true));
        $request = new ServerRequest('GET', '/api/resource')
            ->withHeader('X-API-Key', 'invalid-key');

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs('Invalid API Key.');

        $authenticator->authenticate($request);
    }

    public function testAuthenticateWhenDisabledThrowsUnauthorizedException(): void
    {
        $validator = self::createStub(ApiKeyValidatorInterface::class);
        $props = new ApiKeyAuthProperties('X-API-Key', enabled: false);
        $authenticator = new ApiKeyAuthenticator($validator, $props);

        $request = new ServerRequest('GET', '/api/resource')
            ->withHeader('X-API-Key', 'secret');

        $this->expectException(UnauthorizedException::class);
        $this->expectExceptionMessageIs('API Key authentication is disabled.');

        $authenticator->authenticate($request);
    }
}
