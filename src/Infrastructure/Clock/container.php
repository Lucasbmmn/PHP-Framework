<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Infrastructure\Clock\Property\ClockProperties;
use Lucasbmmn\Framework\Infrastructure\Clock\SystemClock;
use Psr\Clock\ClockInterface;

return [
    ClockInterface::class => static fn (ClockProperties $props): ClockInterface => new SystemClock(new DateTimeZone($props->getTimezone())),
];
