<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Exception;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Throwable;

/**
 * Registry interface for mapping domain and infrastructure exceptions to HTTP responses.
 */
interface ExceptionHandlerRegistryInterface
{
    /**
     * Maps an exception class or interface to an HTTP status code or pre-configured ExceptionMapping.
     *
     * @param class-string<Throwable>                                  $exceptionClass      Exception class or interface name.
     * @param ExceptionMapping|HttpStatus                              $statusOrMapping     HTTP status code or ExceptionMapping instance.
     * @param string|null                                              $errorCode           Default machine-readable error code.
     * @param (callable(Throwable): ?array<string, list<string>>)|null $violationsExtractor Callback to extract violation errors.
     */
    public function map(
        string $exceptionClass,
        ExceptionMapping|HttpStatus $statusOrMapping,
        ?string $errorCode = null,
        ?callable $violationsExtractor = null,
    ): self;

    /**
     * Registers a custom handler callback for an exception class or interface.
     *
     * @param class-string<Throwable>                $exceptionClass Exception class or interface name.
     * @param callable(Throwable): ?ExceptionMapping $handler        Handler returning an ExceptionMapping or null.
     */
    public function registerHandler(
        string $exceptionClass,
        callable $handler,
    ): self;

    /**
     * Resolves the ExceptionMapping for the given Throwable, supporting exact matching and class/interface inheritance.
     *
     * @param Throwable $e Caught exception.
     *
     * @return ExceptionMapping|null Resolved mapping, or null if unhandled.
     */
    public function resolve(Throwable $e): ?ExceptionMapping;

    /**
     * Returns all registered exception mappings.
     *
     * @return array<class-string<Throwable>, ExceptionMapping>
     */
    public function getMappings(): array;
}
