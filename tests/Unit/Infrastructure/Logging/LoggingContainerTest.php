<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Logging;

use DI\ContainerBuilder;
use Lucasbmmn\Framework\Application\ApplicationPaths;
use Lucasbmmn\Framework\Application\ApplicationPathsInterface;
use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProviderInterface;
use Lucasbmmn\Framework\Infrastructure\Logging\LoggerFactoryInterface;
use Lucasbmmn\Framework\Infrastructure\Logging\Property\FingersCrossedProperties;
use Lucasbmmn\Framework\Infrastructure\Logging\Property\LoggerProperties;
use Lucasbmmn\Framework\Infrastructure\Logging\Property\RedactionProperties;
use Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer\SensitiveDataRedactorInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class LoggingContainerTest extends TestCase
{
    public function testLoggingContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Logging/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            ApplicationPathsInterface::class => new ApplicationPaths(sys_get_temp_dir()),
            'config' => [
                'logger' => [
                    'enabled' => true,
                    'name' => 'test_app',
                    'path' => sys_get_temp_dir() . '/test_logging_container.log',
                    'level' => 'DEBUG',
                ],
            ],
            LoggerProperties::class => new LoggerProperties(
                enabled: true,
                name: 'test_app',
                path: sys_get_temp_dir() . '/test_logging_container.log',
            ),
            FingersCrossedProperties::class => new FingersCrossedProperties(),
            RedactionProperties::class => new RedactionProperties(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        self::assertInstanceOf(RequestIdProviderInterface::class, $container->get(RequestIdProviderInterface::class));
        self::assertInstanceOf(LoggerFactoryInterface::class, $container->get(LoggerFactoryInterface::class));
        self::assertInstanceOf(LoggerInterface::class, $container->get(LoggerInterface::class));
        self::assertInstanceOf(SensitiveDataRedactorInterface::class, $container->get(SensitiveDataRedactorInterface::class));
    }
}
