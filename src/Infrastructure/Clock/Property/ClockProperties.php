<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Clock\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for the system clock and timezone.
 */
#[Property('clock')]
final readonly class ClockProperties
{
    /**
     * @param string $timezone Standard timezone identifier (e.g., 'UTC', 'Europe/Paris').
     */
    public function __construct(
        private string $timezone = 'UTC',
    ) {}

    public function getTimezone(): string
    {
        return $this->timezone;
    }
}
