<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Logging;

use DateTimeImmutable;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProvider;
use Lucasbmmn\Framework\Infrastructure\Logging\Handler\DynamicFingersCrossedHandler;
use Monolog\Formatter\LineFormatter;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;

final class DynamicFingersCrossedHandlerTest extends TestCase
{
    public function testDynamicFingersCrossedHandlerTriggersAndCreatesLogFile(): void
    {
        $tempDir = sys_get_temp_dir() . '/dfc_test_' . uniqid();
        mkdir($tempDir, 0o777, true);

        $provider = new RequestIdProvider();
        $provider->setRequestId('test_request_123');

        $handler = new DynamicFingersCrossedHandler(
            logDir: $tempDir,
            requestIdProvider: $provider,
            actionLevel: Level::Error,
            level: Level::Debug,
            formatter: new LineFormatter(),
        );

        // 1. Log debug record - should only be buffered
        $debugRecord = new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'test',
            level: Level::Debug,
            message: 'Debug message',
            context: [],
            extra: [],
        );
        $handler->handle($debugRecord);

        $filesBefore = glob($tempDir . '/*.log');
        self::assertSame([], $filesBefore);

        // 2. Log error record - should trigger stream handler and flush buffer to disk
        $errorRecord = new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'test',
            level: Level::Error,
            message: 'Error critical message',
            context: [],
            extra: [],
        );
        $handler->handle($errorRecord);

        $filesAfter = glob($tempDir . '/*.log');
        self::assertIsArray($filesAfter);
        self::assertNotSame([], $filesAfter);
        self::assertStringContainsString('test_request_123.log', $filesAfter[0]);

        $content = file_get_contents($filesAfter[0]);
        self::assertIsString($content);
        self::assertStringContainsString('Debug message', $content);
        self::assertStringContainsString('Error critical message', $content);

        // 3. Reset handler and log under new Request ID
        $handler->reset();
        $provider->setRequestId('test_request_456');

        $secondErrorRecord = new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'test',
            level: Level::Error,
            message: 'Second error after reset',
            context: [],
            extra: [],
        );
        $handler->handle($secondErrorRecord);

        $allFiles = glob($tempDir . '/*.log');
        self::assertIsArray($allFiles);
        self::assertCount(2, $allFiles);

        $hasSecondFile = array_any($allFiles, static fn (string $path) => str_contains($path, 'test_request_456.log'));
        self::assertTrue($hasSecondFile);

        // Cleanup
        $handler->close();
        foreach ($allFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($tempDir);
    }

    public function testThrowsInvalidArgumentExceptionOnInvalidStringLevel(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Invalid log level name 'invalid_level'.");

        new DynamicFingersCrossedHandler(
            logDir: sys_get_temp_dir(),
            requestIdProvider: new RequestIdProvider(),
            actionLevel: 'invalid_level',
        );
    }

    public function testThrowsInvalidArgumentExceptionOnInvalidIntegerLevel(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Invalid log level value 9999.');

        new DynamicFingersCrossedHandler(
            logDir: sys_get_temp_dir(),
            requestIdProvider: new RequestIdProvider(),
            actionLevel: 9999,
        );
    }
}
