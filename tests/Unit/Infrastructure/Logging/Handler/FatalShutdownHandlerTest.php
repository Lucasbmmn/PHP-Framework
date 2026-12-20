<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Handler {
    function register_shutdown_function(callable $callback): void
    {
        /** @var list<callable> $functions */
        $functions = $GLOBALS['test_registered_shutdown_functions'] ?? [];
        $functions[] = $callback;
        $GLOBALS['test_registered_shutdown_functions'] = $functions;
    }

    /**
     * @return array{type: int, message: string, file: string, line: int}|null
     */
    function error_get_last(): ?array
    {
        $mock = $GLOBALS['test_mock_error_get_last'] ?? null;
        if (is_array($mock)) {
            /** @var array{type: int, message: string, file: string, line: int} $mock */
            return $mock;
        }

        return null;
    }

    function set_error_handler(?callable $callback): mixed
    {
        $GLOBALS['test_registered_error_handler'] = $callback;

        return null;
    }

    function set_exception_handler(?callable $callback): mixed
    {
        $GLOBALS['test_registered_exception_handler'] = $callback;

        return null;
    }
}

namespace Tests\Unit\Infrastructure\Logging\Handler {
    use Lucasbmmn\Framework\Infrastructure\Logging\Handler\FatalShutdownHandler;
    use Override;
    use PHPUnit\Framework\TestCase;
    use Psr\Log\LoggerInterface;
    use RuntimeException;

    class FatalShutdownHandlerTest extends TestCase
    {
        #[Override]
        protected function setUp(): void
        {
            $GLOBALS['test_registered_shutdown_functions'] = [];
            $GLOBALS['test_mock_error_get_last'] = null;
            $GLOBALS['test_registered_error_handler'] = null;
            $GLOBALS['test_registered_exception_handler'] = null;
        }

        #[Override]
        protected function tearDown(): void
        {
            $GLOBALS['test_registered_shutdown_functions'] = [];
            $GLOBALS['test_mock_error_get_last'] = null;
            $GLOBALS['test_registered_error_handler'] = null;
            $GLOBALS['test_registered_exception_handler'] = null;
        }

        public function testRegistersShutdownFunctionAndLogsOnFatalError(): void
        {
            $mockLogger = $this->createMock(LoggerInterface::class);
            $mockLogger->expects(self::once())
                ->method('emergency')
                ->with(
                    'Fatal PHP Shutdown: Out of memory',
                    self::callback(static fn (array $ctx) => $ctx['type'] === E_ERROR && $ctx['file'] === '/app/test.php' && $ctx['line'] === 42),
                );

            $handler = new FatalShutdownHandler($mockLogger, memoryReserveKb: 1);
            $handler->register();

            $registered = $GLOBALS['test_registered_shutdown_functions'];
            self::assertIsArray($registered);
            self::assertCount(1, $registered);

            // Simulate fatal shutdown trigger
            $GLOBALS['test_mock_error_get_last'] = [
                'type' => E_ERROR,
                'message' => 'Out of memory',
                'file' => '/app/test.php',
                'line' => 42,
            ];

            $shutdownCallback = $registered[0];
            self::assertIsCallable($shutdownCallback);
            $shutdownCallback();
        }

        public function testDoesNotLogWhenNoErrorOrNonFatalError(): void
        {
            $mockLogger = $this->createMock(LoggerInterface::class);
            $mockLogger->expects(self::never())->method('emergency');

            $handler = new FatalShutdownHandler($mockLogger);
            $handler->register();

            $registered = $GLOBALS['test_registered_shutdown_functions'];
            self::assertIsArray($registered);

            // 1. No error
            $GLOBALS['test_mock_error_get_last'] = null;
            $shutdownCallback = $registered[0];
            self::assertIsCallable($shutdownCallback);
            $shutdownCallback();

            // 2. Non-fatal notice/warning
            $GLOBALS['test_mock_error_get_last'] = [
                'type' => E_USER_NOTICE,
                'message' => 'Harmless notice',
                'file' => '/app/test.php',
                'line' => 10,
            ];
            $shutdownCallback();
        }

        public function testSubsequentRegisterCallsAreIgnored(): void
        {
            $stubLogger = self::createStub(LoggerInterface::class);
            $handler = new FatalShutdownHandler($stubLogger);

            $handler->register();
            $registered = $GLOBALS['test_registered_shutdown_functions'];
            self::assertIsArray($registered);
            self::assertCount(1, $registered);
            self::assertNotNull($GLOBALS['test_registered_error_handler']);
            self::assertNotNull($GLOBALS['test_registered_exception_handler']);

            // Second register call should be a no-op
            $handler->register();
            $registeredAfter = $GLOBALS['test_registered_shutdown_functions'];
            self::assertIsArray($registeredAfter);
            self::assertCount(1, $registeredAfter);
        }

        public function testHandleErrorLogsWarningForPhpWarnings(): void
        {
            $mockLogger = $this->createMock(LoggerInterface::class);
            $mockLogger->expects(self::once())
                ->method('warning')
                ->with(
                    'PHP Warning: Division by zero',
                    self::callback(static fn (array $ctx) => $ctx['file'] === '/app/math.php' && $ctx['line'] === 15 && $ctx['errno'] === E_WARNING),
                );

            $handler = new FatalShutdownHandler($mockLogger);
            $handler->handleError(E_WARNING, 'Division by zero', '/app/math.php', 15);
        }

        public function testHandleErrorLogsNoticeForPhpNotice(): void
        {
            $mockLogger = $this->createMock(LoggerInterface::class);
            $mockLogger->expects(self::once())
                ->method('notice')
                ->with(
                    'PHP Notice: Undefined array key',
                    self::callback(static fn (array $ctx) => $ctx['file'] === '/app/array.php' && $ctx['line'] === 20 && $ctx['errno'] === E_NOTICE),
                );

            $handler = new FatalShutdownHandler($mockLogger);
            $handler->handleError(E_NOTICE, 'Undefined array key', '/app/array.php', 20);
        }

        public function testHandleExceptionLogsCritical(): void
        {
            $mockLogger = $this->createMock(LoggerInterface::class);
            $mockLogger->expects(self::once())
                ->method('critical')
                ->with(
                    'Uncaught Exception: CLI worker failed',
                    self::callback(static fn (array $ctx) => isset($ctx['exception'], $ctx['file'], $ctx['line'])),
                );

            $handler = new FatalShutdownHandler($mockLogger);
            $handler->handleException(new RuntimeException('CLI worker failed'));
        }
    }
}
