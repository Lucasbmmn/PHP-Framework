<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation\Exception;

use Lucasbmmn\Framework\Exception\FrameworkExceptionInterface;

/**
 * Marker interface for validation failure exceptions.
 */
interface ValidationExceptionInterface extends FrameworkExceptionInterface
{
    /**
     * @return array<string, list<string>> Map of property/field names to lists of violation messages.
     */
    public function getViolations(): array;

    /**
     * @return string|null Machine-readable error code.
     */
    public function getErrorCode(): ?string;
}
