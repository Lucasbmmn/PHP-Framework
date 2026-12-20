<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Property\Exception;

use Lucasbmmn\Framework\Exception\FrameworkExceptionInterface;
use Lucasbmmn\Framework\Exception\RuntimeException;
use Throwable;

/**
 * Exception thrown when configuration property binding or hydration fails.
 */
final class PropertyBindingException extends RuntimeException implements FrameworkExceptionInterface
{
    /**
     * @param string         $message  Error description.
     * @param int            $code     Error code.
     * @param Throwable|null $previous Previous exception in the stack.
     */
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
