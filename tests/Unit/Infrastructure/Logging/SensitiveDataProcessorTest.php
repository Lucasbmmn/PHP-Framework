<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Logging;

use DateTimeImmutable;
use Lucasbmmn\Framework\Infrastructure\Logging\Processor\SensitiveDataProcessor;
use Lucasbmmn\Framework\Infrastructure\Logging\Property\RedactionProperties;
use Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer\SensitiveDataRedactor;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SensitiveDataProcessorTest extends TestCase
{
    public function testSanitizesMessageAndContextWhilePreservingThrowables(): void
    {
        $props = new RedactionProperties(
            bodyKeys: ['password', 'card_number'],
            regexPatterns: [
                'bearer' => '/bearer\s+[a-z0-9._-]+/i',
            ],
        );
        $processor = new SensitiveDataProcessor(new SensitiveDataRedactor($props));

        $exception = new RuntimeException('Original exception');
        $record = new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'test',
            level: Level::Info,
            message: 'User logged in with Bearer my_secret_token_123',
            context: [
                'user' => 'alice',
                'password' => 'super_secret',
                'meta' => [
                    'card_number' => '1234-5678-9012-3456',
                ],
                'exception' => $exception,
            ],
        );

        $processed = $processor($record);

        self::assertSame('User logged in with [REDACTED_BEARER]', $processed->message);
        self::assertSame('alice', $processed->context['user']);
        self::assertSame('[REDACTED]', $processed->context['password']);
        self::assertIsArray($processed->context['meta']);
        self::assertSame('[REDACTED]', $processed->context['meta']['card_number']);
        self::assertSame($exception, $processed->context['exception']);
    }

    public function testSanitizesExtraArray(): void
    {
        $props = new RedactionProperties(bodyKeys: ['api_key']);
        $processor = new SensitiveDataProcessor(new SensitiveDataRedactor($props));

        $record = new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'test',
            level: Level::Info,
            message: 'Testing extra',
            context: [],
            extra: [
                'request_id' => 'req_123',
                'api_key' => 'secret_key_in_extra',
            ],
        );

        $processed = $processor($record);

        self::assertSame('req_123', $processed->extra['request_id']);
        self::assertSame('[REDACTED]', $processed->extra['api_key']);
    }
}
