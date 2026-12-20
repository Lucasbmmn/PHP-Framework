<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Emitter;

use Psr\Http\Message\ResponseInterface;

/**
 * Contract for emitting PSR-7 HTTP response headers and body to the client.
 */
interface EmitterInterface
{
    /**
     * Emits the HTTP status line, response headers, and body to the client.
     *
     * @param ResponseInterface $response The PSR-7 response to emit.
     */
    public function emit(ResponseInterface $response): void;
}
