<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Context;

/**
 * Contract for managing unique request correlation identifiers across log records and services.
 */
interface RequestIdProviderInterface
{
    /**
     * Gets or generates the unique identifier for the current request context.
     *
     * @return string Current request correlation ID.
     */
    public function getRequestId(): string;

    /**
     * Explicitly overrides or sets the request identifier.
     *
     * @param string|null $requestId Custom request ID, or null to clear.
     */
    public function setRequestId(?string $requestId): void;

    /**
     * Resets the cached request identifier.
     */
    public function reset(): void;
}
