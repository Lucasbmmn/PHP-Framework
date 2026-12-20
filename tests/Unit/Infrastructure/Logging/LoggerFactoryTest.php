<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Logging;

use Lucasbmmn\Framework\Application\ApplicationPaths;
use Lucasbmmn\Framework\Application\ApplicationPathsInterface;
use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProvider;
use Lucasbmmn\Framework\Infrastructure\Logging\Enum\LogFormatEnum;
use Lucasbmmn\Framework\Infrastructure\Logging\LoggerFactory;
use Lucasbmmn\Framework\Infrastructure\Logging\Property\FingersCrossedProperties;
use Lucasbmmn\Framework\Infrastructure\Logging\Property\LoggerProperties;
use Lucasbmmn\Framework\Infrastructure\Logging\Property\RedactionProperties;
use Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer\SensitiveDataRedactor;
use Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer\SensitiveDataRedactorInterface;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\Logger;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class LoggerFactoryTest extends TestCase
{
    private RequestIdProvider $requestIdProvider;
    private SensitiveDataRedactorInterface $redactor;
    private ApplicationPathsInterface $paths;

    #[Override]
    protected function setUp(): void
    {
        $this->requestIdProvider = new RequestIdProvider();
        $this->redactor = new SensitiveDataRedactor(new RedactionProperties());
        $this->paths = new ApplicationPaths(sys_get_temp_dir());
    }

    public function testCreatesMonologLoggerWhenEnabledWithJson(): void
    {
        $properties = new LoggerProperties(
            enabled: true,
            name: 'test_channel',
            path: sys_get_temp_dir() . '/test_app.log',
            level: Level::Debug,
            format: LogFormatEnum::JSON,
        );

        $factory = new LoggerFactory($properties, new FingersCrossedProperties(), $this->requestIdProvider, $this->redactor, $this->paths);
        $logger = $factory->createLogger();

        self::assertInstanceOf(Logger::class, $logger);
        self::assertSame('test_channel', $logger->getName());
    }

    public function testCreatesMonologLoggerWithTextFormatAndCreatesMissingLogDir(): void
    {
        $tempDir = sys_get_temp_dir() . '/logger_test_dir_' . uniqid();

        $properties = new LoggerProperties(
            enabled: true,
            name: 'test_text_channel',
            path: $tempDir . '/var/log/app.log',
            level: Level::Info,
            format: LogFormatEnum::TEXT,
        );

        $factory = new LoggerFactory($properties, new FingersCrossedProperties(), $this->requestIdProvider, $this->redactor, $this->paths);
        $logger = $factory->createLogger();

        self::assertInstanceOf(Logger::class, $logger);
        self::assertDirectoryExists($tempDir . '/var/log');

        rmdir($tempDir . '/var/log');
        rmdir($tempDir . '/var');
        rmdir($tempDir);
    }

    public function testCustomFingersCrossedDirectory(): void
    {
        $fcDir = sys_get_temp_dir() . '/fc_traces_' . uniqid();
        $properties = new LoggerProperties(
            enabled: true,
            name: 'test_channel',
            path: sys_get_temp_dir() . '/test_app.log',
        );
        $fcProperties = new FingersCrossedProperties(
            enabled: true,
            dir: $fcDir,
        );

        $factory = new LoggerFactory($properties, $fcProperties, $this->requestIdProvider, $this->redactor, $this->paths);
        $logger = $factory->createLogger();

        self::assertInstanceOf(Logger::class, $logger);
        self::assertSame($fcDir, $fcProperties->getDir());
        self::assertDirectoryExists($fcDir);

        rmdir($fcDir);
    }

    public function testCreatesNullLoggerWhenDisabled(): void
    {
        $properties = new LoggerProperties(
            enabled: false,
            name: 'test_channel',
        );

        $factory = new LoggerFactory($properties, new FingersCrossedProperties(), $this->requestIdProvider, $this->redactor, $this->paths);
        $logger = $factory->createLogger();

        self::assertInstanceOf(NullLogger::class, $logger);
    }

    public function testCreatesLoggerWithInjectedApplicationPaths(): void
    {
        $baseDir = sys_get_temp_dir() . '/paths_log_test_' . uniqid();
        $paths = new ApplicationPaths($baseDir);

        $properties = new LoggerProperties(
            enabled: true,
            name: 'paths_channel',
            path: 'logs/app.log',
        );
        $fcProperties = new FingersCrossedProperties(
            enabled: true,
            dir: 'logs/fc',
        );

        $factory = new LoggerFactory(
            $properties,
            $fcProperties,
            $this->requestIdProvider,
            $this->redactor,
            paths: $paths,
        );
        $logger = $factory->createLogger();

        self::assertInstanceOf(Logger::class, $logger);
        self::assertDirectoryExists($baseDir . '/logs/fc');

        if (is_file($baseDir . '/logs/app.log')) {
            unlink($baseDir . '/logs/app.log');
        }
        if (is_dir($baseDir . '/logs/fc')) {
            rmdir($baseDir . '/logs/fc');
        }
        if (is_dir($baseDir . '/logs')) {
            rmdir($baseDir . '/logs');
        }
        if (is_dir($baseDir)) {
            rmdir($baseDir);
        }
    }

    public function testCreatesRotatingFileHandlerWhenMaxFilesIsGreaterThanZero(): void
    {
        $properties = new LoggerProperties(
            enabled: true,
            name: 'test_rotating',
            path: sys_get_temp_dir() . '/test_rotating.log',
            level: Level::Debug,
            format: LogFormatEnum::JSON,
            maxFiles: 7,
        );

        $factory = new LoggerFactory($properties, new FingersCrossedProperties(), $this->requestIdProvider, $this->redactor, $this->paths);
        $logger = $factory->createLogger();

        self::assertInstanceOf(Logger::class, $logger);
        $handlers = $logger->getHandlers();
        self::assertInstanceOf(RotatingFileHandler::class, $handlers[0]);
    }
}
