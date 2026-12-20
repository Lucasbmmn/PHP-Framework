<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Clock;

use DateTimeImmutable;
use DateTimeZone;
use Lucasbmmn\Framework\Infrastructure\Clock\SystemClock;
use PHPUnit\Framework\TestCase;

final class SystemClockTest extends TestCase
{
    public function testImplementsClockInterface(): void
    {
        $tz = new DateTimeZone('UTC');
        $clock = new SystemClock($tz);

        self::assertSame($tz, $clock->getTimezone());
    }

    public function testNowReturnsCurrentDateTimeImmutableInConstructedTimezone(): void
    {
        $tz = new DateTimeZone('Europe/Paris');
        $before = new DateTimeImmutable('now', $tz);
        $clock = new SystemClock($tz);
        $now = $clock->now();
        $after = new DateTimeImmutable('now', $tz);

        self::assertSame('Europe/Paris', $now->getTimezone()->getName());
        self::assertGreaterThanOrEqual($before->getTimestamp(), $now->getTimestamp());
        self::assertLessThanOrEqual($after->getTimestamp(), $now->getTimestamp());
    }
}
