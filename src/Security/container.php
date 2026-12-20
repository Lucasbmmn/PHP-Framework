<?php

declare(strict_types=1);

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
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

use function DI\autowire;

return [
    PasswordHasherInterface::class => autowire(Argon2idPasswordHasher::class),

    BearerTokenAuthenticator::class => autowire(BearerTokenAuthenticator::class),
    CookieAuthenticator::class => autowire(CookieAuthenticator::class),
    ApiKeyAuthenticator::class => autowire(ApiKeyAuthenticator::class),

    AuthenticatorInterface::class => static function (ContainerInterface $c): AuthenticatorInterface {
        /** @var LoggerInterface $logger */
        $logger = $c->get(LoggerInterface::class);

        /** @var list<AuthenticatorInterface> $authenticators */
        $authenticators = [];

        // 1. Custom authenticators registered under 'security.authenticators' (array or iterable)
        if ($c->has('security.authenticators')) {
            $custom = $c->get('security.authenticators');
            if (is_iterable($custom)) {
                foreach ($custom as $auth) {
                    if ($auth instanceof AuthenticatorInterface) {
                        $authenticators[] = $auth;
                    }
                }
            }
        }

        // 2. BearerTokenAuthenticator
        /** @var BearerAuthProperties $bearerProps */
        $bearerProps = $c->get(BearerAuthProperties::class);
        if ($bearerProps->isEnabled()) {
            if (!$c->has(BearerTokenValidatorInterface::class)) {
                throw new LogicException(
                    'Bearer authentication is enabled, but ' . BearerTokenValidatorInterface::class . ' is not registered in the container.',
                );
            }

            /** @var AuthenticatorInterface $bearerAuth */
            $bearerAuth = $c->get(BearerTokenAuthenticator::class);
            $authenticators[] = $bearerAuth;
        }

        // 3. CookieAuthenticator
        /** @var CookieAuthProperties $cookieProps */
        $cookieProps = $c->get(CookieAuthProperties::class);
        if ($cookieProps->isEnabled()) {
            if (!$c->has(CookieValidatorInterface::class)) {
                throw new LogicException(
                    'Cookie authentication is enabled, but ' . CookieValidatorInterface::class . ' is not registered in the container.',
                );
            }

            /** @var AuthenticatorInterface $cookieAuth */
            $cookieAuth = $c->get(CookieAuthenticator::class);
            $authenticators[] = $cookieAuth;
        }

        // 4. ApiKeyAuthenticator
        /** @var ApiKeyAuthProperties $apiKeyProps */
        $apiKeyProps = $c->get(ApiKeyAuthProperties::class);
        if ($apiKeyProps->isEnabled()) {
            if (!$c->has(ApiKeyValidatorInterface::class)) {
                throw new LogicException(
                    'API Key authentication is enabled, but ' . ApiKeyValidatorInterface::class . ' is not registered in the container.',
                );
            }

            /** @var AuthenticatorInterface $apiKeyAuth */
            $apiKeyAuth = $c->get(ApiKeyAuthenticator::class);
            $authenticators[] = $apiKeyAuth;
        }

        return new CompositeAuthenticator($authenticators, $logger);
    },
];
