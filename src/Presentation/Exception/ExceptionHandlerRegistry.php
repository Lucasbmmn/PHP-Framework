<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Exception;

use Lucasbmmn\Framework\Exception\AccessDeniedExceptionInterface;
use Lucasbmmn\Framework\Exception\BadGatewayExceptionInterface;
use Lucasbmmn\Framework\Exception\ConflictExceptionInterface;
use Lucasbmmn\Framework\Exception\InvalidOperationExceptionInterface;
use Lucasbmmn\Framework\Exception\NotFoundExceptionInterface;
use Lucasbmmn\Framework\Exception\QuotaExceededExceptionInterface;
use Lucasbmmn\Framework\Exception\UnauthorizedExceptionInterface;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Validation\Exception\ValidationExceptionInterface;
use Override;
use Throwable;

/**
 * Registry mapping exceptions to HTTP status codes, error codes, and validation violations.
 *
 * Stores configured ExceptionMapping instances per exception class or interface.
 */
final class ExceptionHandlerRegistry implements ExceptionHandlerRegistryInterface
{
    /** @var array<class-string<Throwable>, ExceptionMapping> */
    private array $mappings = [];

    /** @var array<class-string<Throwable>, callable(Throwable): ?ExceptionMapping> */
    private array $handlers = [];

    public function __construct()
    {
        $this->registerDefaults();
    }

    #[Override]
    public function map(
        string $exceptionClass,
        ExceptionMapping|HttpStatus $statusOrMapping,
        ?string $errorCode = null,
        ?callable $violationsExtractor = null,
    ): self {
        if ($statusOrMapping instanceof ExceptionMapping) {
            $this->mappings[$exceptionClass] = $statusOrMapping;
        } else {
            $this->mappings[$exceptionClass] = new ExceptionMapping(
                status: $statusOrMapping,
                errorCode: $errorCode,
                violationsExtractor: $violationsExtractor,
            );
        }

        return $this;
    }

    #[Override]
    public function registerHandler(string $exceptionClass, callable $handler): self
    {
        $this->handlers[$exceptionClass] = $handler;

        return $this;
    }

    #[Override]
    public function resolve(Throwable $e): ?ExceptionMapping
    {
        $exceptionClass = $e::class;

        // 1. Exact match in custom handlers
        if (isset($this->handlers[$exceptionClass])) {
            return ($this->handlers[$exceptionClass])($e);
        }

        // 2. Exact match in standard mappings
        if (isset($this->mappings[$exceptionClass])) {
            return $this->mappings[$exceptionClass]->resolveFor($e);
        }

        // 3. Inheritance / interface match in custom handlers
        foreach ($this->handlers as $targetClass => $handler) {
            if ($e instanceof $targetClass) {
                return $handler($e);
            }
        }

        // 4. Inheritance / interface match in standard mappings
        foreach ($this->mappings as $targetClass => $mapping) {
            if ($e instanceof $targetClass) {
                return $mapping->resolveFor($e);
            }
        }

        return null;
    }

    #[Override]
    public function getMappings(): array
    {
        return $this->mappings;
    }

    /**
     * Registers default framework exception mappings.
     */
    private function registerDefaults(): void
    {
        $this->map(
            InvalidOperationExceptionInterface::class,
            HttpStatus::BAD_REQUEST,
            'INVALID_OPERATION',
        );

        $this->map(
            UnauthorizedExceptionInterface::class,
            HttpStatus::UNAUTHORIZED,
            'UNAUTHORIZED',
        );

        $this->map(
            AccessDeniedExceptionInterface::class,
            HttpStatus::FORBIDDEN,
            'ACCESS_DENIED',
        );
        $this->map(
            NotFoundExceptionInterface::class,
            HttpStatus::NOT_FOUND,
            'RESOURCE_NOT_FOUND',
        );

        $this->map(
            ConflictExceptionInterface::class,
            HttpStatus::CONFLICT,
            'RESOURCE_CONFLICT',
        );

        $this->map(
            ValidationExceptionInterface::class,
            HttpStatus::UNPROCESSABLE_ENTITY,
            'VALIDATION_FAILED',
            static fn (Throwable $e) => $e instanceof ValidationExceptionInterface ? $e->getViolations() : null,
        );

        $this->map(
            QuotaExceededExceptionInterface::class,
            HttpStatus::TOO_MANY_REQUESTS,
            'QUOTA_EXCEEDED',
        );

        $this->map(
            BadGatewayExceptionInterface::class,
            HttpStatus::BAD_GATEWAY,
            'UPSTREAM_HTTP_ERROR',
        );
    }
}
