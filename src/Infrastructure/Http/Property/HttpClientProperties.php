<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Http\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for outgoing HTTP client requests and retry policies.
 */
#[Property('http')]
final readonly class HttpClientProperties
{
    /**
     * @param int  $timeout      Connection and transfer timeout in seconds.
     * @param bool $enableRetry  Whether automatic retry on transient error is enabled.
     * @param int  $maxRetries   Maximum retry attempts allowed.
     * @param int  $retryDelayMs Base delay between retries in milliseconds.
     */
    public function __construct(
        private int $timeout = 10,
        private bool $enableRetry = true,
        private int $maxRetries = 3,
        private int $retryDelayMs = 1000,
    ) {}

    public function getTimeout(): int
    {
        return $this->timeout;
    }

    public function isRetryEnabled(): bool
    {
        return $this->enableRetry;
    }

    public function getMaxRetries(): int
    {
        return $this->maxRetries;
    }

    public function getRetryDelayMs(): int
    {
        return $this->retryDelayMs;
    }
}
