<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Async\Dto;

use DateTimeImmutable;
use DateTimeInterface;
use JsonSerializable;
use Override;

/**
 * DTO representing the HTTP response payload for an accepted asynchronous job.
 */
final readonly class AsyncResponseDto implements JsonSerializable
{
    /**
     * @param string            $jobId     Unique identifier of the accepted job.
     * @param string            $status    Status string (e.g. 'accepted').
     * @param string            $message   Human-readable description of the job state.
     * @param DateTimeImmutable $createdAt Timestamp when the job was accepted.
     */
    public function __construct(
        private string $jobId,
        private string $status,
        private string $message,
        private DateTimeImmutable $createdAt,
    ) {}

    public function getJobId(): string
    {
        return $this->jobId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return array{status: string, job_id: string, message: string, created_at: string}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'status' => $this->status,
            'job_id' => $this->jobId,
            'message' => $this->message,
            'created_at' => $this->createdAt->format(DateTimeInterface::ATOM),
        ];
    }
}
