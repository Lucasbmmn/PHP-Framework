<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Clock;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Psr\Clock\ClockInterface;

/**
 * PSR-20 Clock implementation providing timezone-aware current time instances.
 */
final readonly class SystemClock implements ClockInterface
{
    /**
     * @param DateTimeZone $timezone The timezone to anchor timestamps to.
     */
    public function __construct(
        private DateTimeZone $timezone,
    ) {}

    public function getTimezone(): DateTimeZone
    {
        return $this->timezone;
    }

    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', $this->timezone);
    }
}
