<?php

declare(strict_types=1);

namespace Tests\Unit\Async\Model;

use DateTimeImmutable;
use Lucasbmmn\Framework\Async\Model\AsyncJob;
use PHPUnit\Framework\TestCase;

final class AsyncJobTest extends TestCase
{
    public function testGetters(): void
    {
        $createdAt = new DateTimeImmutable('2026-08-17T12:00:00+00:00');
        $jobId = 'job_abcdef123456';

        $job = new AsyncJob($jobId, $createdAt);

        self::assertSame($jobId, $job->getJobId());
        self::assertSame($createdAt, $job->getCreatedAt());
    }
}
