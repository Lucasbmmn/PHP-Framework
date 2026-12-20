<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Exception;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Validation\Exception\ValidationExceptionInterface;
use Throwable;

/**
 * Value object representing HTTP mapping configuration and details for an exception.
 */
final readonly class ExceptionMapping
{
    /**
     * @param HttpStatus                                               $status              HTTP status to respond with.
     * @param string|null                                              $errorCode           Machine-readable application error code.
     * @param array<string, list<string>>|null                         $violations          Validation violations if statically defined.
     * @param (callable(Throwable): ?array<string, list<string>>)|null $violationsExtractor Optional callback to dynamically extract violations from exception.
     */
    public function __construct(
        private HttpStatus $status,
        private ?string $errorCode = null,
        private ?array $violations = null,
        private mixed $violationsExtractor = null,
    ) {}

    public function getStatus(): HttpStatus
    {
        return $this->status;
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    /**
     * @return array<string, list<string>>|null
     */
    public function getViolations(): ?array
    {
        return $this->violations;
    }

    /**
     * @return (callable(Throwable): ?array<string, list<string>>)|null
     */
    public function getViolationsExtractor(): ?callable
    {
        return $this->violationsExtractor;
    }

    /**
     * Resolves this mapping for a specific thrown exception instance.
     *
     * Extracts dynamic error code and violations if present on the exception instance.
     *
     * @param Throwable $e Caught exception instance.
     *
     * @return self Resolved mapping instance.
     */
    public function resolveFor(Throwable $e): self
    {
        $errorCode = match (true) {
            $e instanceof HttpExceptionInterface, $e instanceof ValidationExceptionInterface => $e->getErrorCode() ?? $this->errorCode,
            default => $this->errorCode,
        };

        $violations = $this->violations;
        if ($this->violationsExtractor !== null) {
            $violations = ($this->violationsExtractor)($e);
        } elseif ($violations === null && $e instanceof ValidationExceptionInterface) {
            $violations = $e->getViolations();
        }

        return new self(
            status: $this->status,
            errorCode: $errorCode,
            violations: $violations,
            violationsExtractor: $this->violationsExtractor,
        );
    }
}
