<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProvider;
use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProviderInterface;
use Lucasbmmn\Framework\Infrastructure\Logging\Handler\FatalShutdownHandler;
use Lucasbmmn\Framework\Infrastructure\Logging\Handler\FatalShutdownHandlerInterface;
use Lucasbmmn\Framework\Infrastructure\Logging\LoggerFactory;
use Lucasbmmn\Framework\Infrastructure\Logging\LoggerFactoryInterface;
use Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer\SensitiveDataRedactor;
use Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer\SensitiveDataRedactorInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

use function DI\autowire;

return [
    RequestIdProviderInterface::class => autowire(RequestIdProvider::class),

    LoggerFactoryInterface::class => autowire(LoggerFactory::class),

    LoggerInterface::class => static function (ContainerInterface $c): LoggerInterface {
        /** @var LoggerFactoryInterface $factory */
        $factory = $c->get(LoggerFactoryInterface::class);

        return $factory->createLogger();
    },

    FatalShutdownHandlerInterface::class => autowire(FatalShutdownHandler::class),

    SensitiveDataRedactorInterface::class => autowire(SensitiveDataRedactor::class),
];
