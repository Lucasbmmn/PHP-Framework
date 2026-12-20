<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Context;

use Override;
use Throwable;

/**
 * In-memory provider managing request correlation IDs with random generation fallback.
 */
final class RequestIdProvider implements RequestIdProviderInterface
{
    private ?string $requestId = null;

    #[Override]
    public function getRequestId(): string
    {
        if ($this->requestId === null) {
            $this->requestId = $this->generateId();
        }

        return $this->requestId;
    }

    #[Override]
    public function setRequestId(?string $requestId): void
    {
        $this->requestId = $requestId;
    }

    #[Override]
    public function reset(): void
    {
        $this->requestId = null;
    }

    /**
     * Generates a unique request identifier prefixed with 'req_'.
     *
     * @return string Unique request identifier prefixed with 'req_'.
     */
    private function generateId(): string
    {
        try {
            return 'req_' . bin2hex(random_bytes(8));
        } catch (Throwable) {
            // Fall back to pseudo-random numbers if CSPRNG is unavailable
            return 'req_' . sprintf('%08x%08x', mt_rand(), mt_rand());
        }
    }
}
