<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Exception;

use Lucasbmmn\Framework\Exception\FrameworkExceptionInterface;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;

/**
 * Contract for HTTP exceptions with status code, reason phrase, and optional error code.
 */
interface HttpExceptionInterface extends FrameworkExceptionInterface
{
    /**
     * Gets the associated HTTP status.
     */
    public function getStatus(): HttpStatus;

    /**
     * Gets the HTTP reason phrase or error title (e.g. 'Not Found').
     */
    public function getError(): string;

    /**
     * Gets the machine-readable application error code string, if specified.
     */
    public function getErrorCode(): ?string;
}
