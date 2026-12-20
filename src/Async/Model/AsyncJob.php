<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Async\Model;

use DateTimeImmutable;

/**
 * Domain model representing a scheduled asynchronous background task.
 */
final readonly class AsyncJob
{
    /**
     * @param string            $jobId     Unique job identifier.
     * @param DateTimeImmutable $createdAt Timestamp when the job was dispatched.
     */
    public function __construct(
        private string $jobId,
        private DateTimeImmutable $createdAt,
    ) {}

    public function getJobId(): string
    {
        return $this->jobId;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
