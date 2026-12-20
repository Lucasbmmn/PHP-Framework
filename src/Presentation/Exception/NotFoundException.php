<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Exception;

use Lucasbmmn\Framework\Exception\NotFoundExceptionInterface;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Throwable;

/**
 * HTTP 404 Not Found exception.
 */
class NotFoundException extends HttpException implements NotFoundExceptionInterface
{
    /**
     * @param string         $message   Detailed error message.
     * @param string|null    $errorCode Optional machine-readable error code.
     * @param int            $code      Exception code.
     * @param Throwable|null $previous  Previous exception in chain.
     */
    public function __construct(
        string $message = 'Not Found',
        ?string $errorCode = null,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, HttpStatus::NOT_FOUND, $errorCode, $code, $previous);
    }
}
