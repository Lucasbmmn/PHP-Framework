<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Exception;

use Lucasbmmn\Framework\Exception\UnauthorizedExceptionInterface;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Throwable;

/**
 * HTTP 401 Unauthorized exception.
 */
class UnauthorizedException extends HttpException implements UnauthorizedExceptionInterface
{
    /**
     * @param string         $message   Detailed error message.
     * @param string|null    $errorCode Optional machine-readable error code.
     * @param int            $code      Exception code.
     * @param Throwable|null $previous  Previous exception in chain.
     */
    public function __construct(
        string $message = 'Unauthorized',
        ?string $errorCode = null,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, HttpStatus::UNAUTHORIZED, $errorCode, $code, $previous);
    }
}
