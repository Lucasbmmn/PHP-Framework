<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Exception;

use Lucasbmmn\Framework\Exception\RuntimeException;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Override;
use Throwable;

/**
 * Base abstract HTTP exception carrying HTTP status, reason phrases, and error codes.
 */
abstract class HttpException extends RuntimeException implements HttpExceptionInterface
{
    /**
     * @param string         $message   Detailed error description.
     * @param HttpStatus     $status    HTTP status enum (defaults to HttpStatus::INTERNAL_SERVER_ERROR).
     * @param string|null    $errorCode Optional machine-readable error code.
     * @param int            $code      Exception code.
     * @param Throwable|null $previous  Previous exception in chain.
     */
    public function __construct(
        string $message = '',
        private readonly HttpStatus $status = HttpStatus::INTERNAL_SERVER_ERROR,
        private readonly ?string $errorCode = null,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    #[Override]
    public function getStatus(): HttpStatus
    {
        return $this->status;
    }

    #[Override]
    public function getError(): string
    {
        return $this->status->phrase();
    }

    #[Override]
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }
}
