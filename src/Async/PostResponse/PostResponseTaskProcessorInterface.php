<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Async\PostResponse;

/**
 * Contract for processing background tasks after HTTP response emission.
 */
interface PostResponseTaskProcessorInterface
{
    /**
     * Executes queued background tasks after HTTP response emission has concluded.
     */
    public function process(): void;
}
