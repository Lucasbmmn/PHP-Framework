<?php

declare(strict_types=1);

namespace Tests\Unit\Async\PostResponse;

use Lucasbmmn\Framework\Async\PostResponse\NullPostResponseTaskProcessor;
use PHPUnit\Framework\TestCase;

final class NullPostResponseTaskProcessorTest extends TestCase
{
    public function testProcessDoesNothing(): void
    {
        $processor = new NullPostResponseTaskProcessor();
        $processor->process();
        $this->expectNotToPerformAssertions();
    }
}
