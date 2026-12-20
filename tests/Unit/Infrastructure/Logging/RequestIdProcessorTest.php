<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Logging;

use DateTimeImmutable;
use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProviderInterface;
use Lucasbmmn\Framework\Infrastructure\Logging\Processor\RequestIdProcessor;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;

final class RequestIdProcessorTest extends TestCase
{
    public function testAddsRequestIdToExtraContext(): void
    {
        $provider = $this->createMock(RequestIdProviderInterface::class);
        $provider->expects(self::once())
            ->method('getRequestId')
            ->willReturn('req-abc-123');

        $processor = new RequestIdProcessor($provider);
        $record = new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'app',
            level: Level::Info,
            message: 'Test message',
            context: [],
            extra: [],
        );

        $processed = $processor($record);

        self::assertArrayHasKey('request_id', $processed->extra);
        self::assertSame('req-abc-123', $processed->extra['request_id']);
    }
}
