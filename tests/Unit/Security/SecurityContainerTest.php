<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use DI\ContainerBuilder;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Security\Authentication\ApiKeyAuthenticator;
use Lucasbmmn\Framework\Security\Authentication\ApiKeyValidatorInterface;
use Lucasbmmn\Framework\Security\Authentication\AuthenticatorInterface;
use Lucasbmmn\Framework\Security\Authentication\BearerTokenAuthenticator;
use Lucasbmmn\Framework\Security\Authentication\BearerTokenValidatorInterface;
use Lucasbmmn\Framework\Security\Authentication\CompositeAuthenticator;
use Lucasbmmn\Framework\Security\Authentication\CookieAuthenticator;
use Lucasbmmn\Framework\Security\Authentication\CookieValidatorInterface;
use Lucasbmmn\Framework\Security\Authentication\Property\ApiKeyAuthProperties;
use Lucasbmmn\Framework\Security\Authentication\Property\BearerAuthProperties;
use Lucasbmmn\Framework\Security\Authentication\Property\CookieAuthProperties;
use Lucasbmmn\Framework\Security\Password\Argon2idPasswordHasher;
use Lucasbmmn\Framework\Security\Password\PasswordHasherInterface;
use Lucasbmmn\Framework\Security\Password\Property\Argon2idProperties;
use Lucasbmmn\Framework\Security\Property\CorsProperties;
use Lucasbmmn\Framework\Security\Property\SecurityProperties;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class SecurityContainerTest extends TestCase
{
    public function testSecurityContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Security/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            'config' => [
                'security' => [
                    'cors' => [
                        'allow_origin' => 'https://example.com',
                        'allow_methods' => 'GET, POST',
                        'allow_headers' => 'Content-Type, Authorization',
                    ],
                    'auth' => [
                        'default_required' => true,
                        'whitelist' => ['/public'],
                        'blacklist' => ['/private'],
                        'redirect_url' => '/auth/login',
                        'cookie' => [
                            'name' => 'custom_token',
                        ],
                        'api_key' => [
                            'header_name' => 'X-Secret-Key',
                        ],
                    ],
                ],
            ],
            CorsProperties::class => new CorsProperties(
                allowOrigin: 'https://example.com',
                allowMethods: 'GET, POST',
                allowHeaders: 'Content-Type, Authorization',
            ),
            SecurityProperties::class => new SecurityProperties(
                defaultRequired: true,
                whitelist: ['/public'],
                blacklist: ['/private'],
                redirectUrl: '/auth/login',
            ),
            CookieAuthProperties::class => new CookieAuthProperties(name: 'custom_token', enabled: true),
            ApiKeyAuthProperties::class => new ApiKeyAuthProperties(headerName: 'X-Secret-Key', enabled: true),
            BearerAuthProperties::class => new BearerAuthProperties(enabled: true),
            Argon2idProperties::class => new Argon2idProperties(),
            BearerTokenValidatorInterface::class => self::createStub(BearerTokenValidatorInterface::class),
            CookieValidatorInterface::class => self::createStub(CookieValidatorInterface::class),
            ApiKeyValidatorInterface::class => self::createStub(ApiKeyValidatorInterface::class),
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $bearerAuth = $container->get(BearerTokenAuthenticator::class);
        self::assertInstanceOf(BearerTokenAuthenticator::class, $bearerAuth);

        $cookieAuth = $container->get(CookieAuthenticator::class);
        self::assertInstanceOf(CookieAuthenticator::class, $cookieAuth);

        $apiKeyAuth = $container->get(ApiKeyAuthenticator::class);
        self::assertInstanceOf(ApiKeyAuthenticator::class, $apiKeyAuth);

        $compositeAuth = $container->get(AuthenticatorInterface::class);
        self::assertInstanceOf(CompositeAuthenticator::class, $compositeAuth);
        self::assertCount(3, $compositeAuth->getAuthenticators());

        $passwordHasher = $container->get(PasswordHasherInterface::class);
        self::assertInstanceOf(Argon2idPasswordHasher::class, $passwordHasher);
    }

    public function testSecurityContainerResolvesOnlyBoundValidatorsWithoutCrashing(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Security/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            BearerAuthProperties::class => new BearerAuthProperties(enabled: true),
            BearerTokenValidatorInterface::class => self::createStub(BearerTokenValidatorInterface::class),
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $compositeAuth = $container->get(AuthenticatorInterface::class);
        self::assertInstanceOf(CompositeAuthenticator::class, $compositeAuth);
        self::assertCount(1, $compositeAuth->getAuthenticators());
        self::assertInstanceOf(BearerTokenAuthenticator::class, $compositeAuth->getAuthenticators()[0]);
    }

    public function testSecurityContainerOmitsDisabledAuthenticators(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Security/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            CookieAuthProperties::class => new CookieAuthProperties(enabled: false),
            ApiKeyAuthProperties::class => new ApiKeyAuthProperties(enabled: true),
            BearerAuthProperties::class => new BearerAuthProperties(enabled: true),
            BearerTokenValidatorInterface::class => self::createStub(BearerTokenValidatorInterface::class),
            CookieValidatorInterface::class => self::createStub(CookieValidatorInterface::class),
            ApiKeyValidatorInterface::class => self::createStub(ApiKeyValidatorInterface::class),
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        /** @var CompositeAuthenticator $compositeAuth */
        $compositeAuth = $container->get(AuthenticatorInterface::class);
        self::assertCount(2, $compositeAuth->getAuthenticators());
        self::assertInstanceOf(BearerTokenAuthenticator::class, $compositeAuth->getAuthenticators()[0]);
        self::assertInstanceOf(ApiKeyAuthenticator::class, $compositeAuth->getAuthenticators()[1]);
    }

    public function testSecurityContainerIncludesCustomAuthenticators(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Security/container.php';
        self::assertIsArray($definitions);

        $customAuth = self::createStub(AuthenticatorInterface::class);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            'security.authenticators' => [$customAuth],
            BearerAuthProperties::class => new BearerAuthProperties(enabled: true),
            BearerTokenValidatorInterface::class => self::createStub(BearerTokenValidatorInterface::class),
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        /** @var CompositeAuthenticator $compositeAuth */
        $compositeAuth = $container->get(AuthenticatorInterface::class);
        self::assertCount(2, $compositeAuth->getAuthenticators());
        self::assertSame($customAuth, $compositeAuth->getAuthenticators()[0]);
        self::assertInstanceOf(BearerTokenAuthenticator::class, $compositeAuth->getAuthenticators()[1]);
    }

    public function testThrowsWhenBearerEnabledButValidatorMissing(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Security/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            BearerAuthProperties::class => new BearerAuthProperties(enabled: true),
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('Bearer authentication is enabled, but ' . BearerTokenValidatorInterface::class . ' is not registered in the container.');

        $container->get(AuthenticatorInterface::class);
    }

    public function testThrowsWhenCookieEnabledButValidatorMissing(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Security/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            CookieAuthProperties::class => new CookieAuthProperties(enabled: true),
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('Cookie authentication is enabled, but ' . CookieValidatorInterface::class . ' is not registered in the container.');

        $container->get(AuthenticatorInterface::class);
    }

    public function testThrowsWhenApiKeyEnabledButValidatorMissing(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Security/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            ApiKeyAuthProperties::class => new ApiKeyAuthProperties(enabled: true),
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('API Key authentication is enabled, but ' . ApiKeyValidatorInterface::class . ' is not registered in the container.');

        $container->get(AuthenticatorInterface::class);
    }

    public function testSecurityContainerResolvesEmptyCompositeWhenAllAuthenticatorsDefaultDisabled(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Security/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            CookieAuthProperties::class => new CookieAuthProperties(enabled: false),
            ApiKeyAuthProperties::class => new ApiKeyAuthProperties(enabled: false),
            BearerAuthProperties::class => new BearerAuthProperties(enabled: false),
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $compositeAuth = $container->get(AuthenticatorInterface::class);
        self::assertInstanceOf(CompositeAuthenticator::class, $compositeAuth);
        self::assertCount(0, $compositeAuth->getAuthenticators());
    }
}
