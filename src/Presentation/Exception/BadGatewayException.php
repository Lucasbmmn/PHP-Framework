<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Exception;

use Lucasbmmn\Framework\Exception\BadGatewayExceptionInterface;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Throwable;

/**
 * HTTP 502 Bad Gateway exception.
 */
class BadGatewayException extends HttpException implements BadGatewayExceptionInterface
{
    /**
     * @param string         $message   Detailed error message.
     * @param string|null    $errorCode Optional machine-readable error code.
     * @param int            $code      Exception code.
     * @param Throwable|null $previous  Previous exception in chain.
     */
    public function __construct(
        string $message = 'Bad Gateway',
        ?string $errorCode = 'BAD_GATEWAY',
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, HttpStatus::BAD_GATEWAY, $errorCode, $code, $previous);
    }
}
