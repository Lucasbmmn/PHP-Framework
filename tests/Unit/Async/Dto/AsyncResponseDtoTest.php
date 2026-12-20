<?php

declare(strict_types=1);

namespace Tests\Unit\Async\Dto;

use DateTimeImmutable;
use DateTimeInterface;
use Lucasbmmn\Framework\Async\Dto\AsyncResponseDto;
use PHPUnit\Framework\TestCase;

final class AsyncResponseDtoTest extends TestCase
{
    public function testGettersAndJsonSerialization(): void
    {
        $createdAt = new DateTimeImmutable('2026-08-17T14:30:00+00:00');
        $dto = new AsyncResponseDto(
            jobId: 'job_123456',
            status: 'accepted',
            message: 'Processing task in background.',
            createdAt: $createdAt,
        );

        self::assertSame('job_123456', $dto->getJobId());
        self::assertSame('accepted', $dto->getStatus());
        self::assertSame('Processing task in background.', $dto->getMessage());
        self::assertSame($createdAt, $dto->getCreatedAt());

        $expectedJson = [
            'status' => 'accepted',
            'job_id' => 'job_123456',
            'message' => 'Processing task in background.',
            'created_at' => $createdAt->format(DateTimeInterface::ATOM),
        ];

        self::assertSame($expectedJson, $dto->jsonSerialize());
    }
}
