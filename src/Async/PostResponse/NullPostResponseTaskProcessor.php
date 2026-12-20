<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Async\PostResponse;

use Override;

/**
 * No-op implementation of the post-response task processor.
 *
 * Used as a default Null Object when no background task processing is configured.
 */
final readonly class NullPostResponseTaskProcessor implements PostResponseTaskProcessorInterface
{
    #[Override]
    public function process(): void
    {
        // No-op
    }
}
