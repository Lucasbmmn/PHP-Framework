<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Application;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Core contract for the application kernel.
 *
 * Coordinates request handling through a PSR-15 pipeline, response emission,
 * and post-response background task processing.
 */
interface ApplicationInterface
{
    /**
     * Handles an incoming PSR-7 HTTP request through the PSR-15 middleware pipeline.
     *
     * @param ServerRequestInterface $request The incoming HTTP request.
     *
     * @return ResponseInterface The generated HTTP response.
     */
    public function handle(ServerRequestInterface $request): ResponseInterface;

    /**
     * Emits the PSR-7 HTTP response headers and body to the client.
     *
     * @param ResponseInterface $response The response to emit.
     */
    public function emit(ResponseInterface $response): void;

    /**
     * Executes any queued asynchronous tasks after the HTTP response has been emitted.
     */
    public function processPostResponse(): void;

    /**
     * Executes the full request-response cycle:
     * handles via the middleware pipeline, emits response, and processes background tasks.
     *
     * @param ServerRequestInterface $request The incoming HTTP request.
     */
    public function run(ServerRequestInterface $request): void;
}
