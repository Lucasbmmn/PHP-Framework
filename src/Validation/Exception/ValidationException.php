<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation\Exception;

use Lucasbmmn\Framework\Exception\RuntimeException;
use Override;
use Throwable;

/**
 * Domain exception thrown when an object fails constraint validation, containing the violation list.
 */
class ValidationException extends RuntimeException implements ValidationExceptionInterface
{
    /**
     * @param array<string, list<string>> $violations Map of property names to lists of violation messages.
     * @param string                      $message    Detailed validation failure message.
     * @param string|null                 $errorCode  Machine-readable application error code.
     * @param int                         $code       Exception code.
     * @param Throwable|null              $previous   Previous exception in the stack.
     */
    public function __construct(
        private readonly array $violations,
        string $message = 'Validation failed',
        private readonly ?string $errorCode = null,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    #[Override]
    public function getViolations(): array
    {
        return $this->violations;
    }

    #[Override]
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }
}
