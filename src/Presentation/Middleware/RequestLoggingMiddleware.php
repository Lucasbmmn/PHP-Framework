<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use Lucasbmmn\Framework\Util\ClientIpResolver;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Middleware that tracks request execution time and logs HTTP access events.
 *
 * Emits log messages graded by HTTP status code severity (error for 5xx, warning for 4xx, info otherwise)
 * along with execution duration, client IP, user agent, and memory usage.
 */
final readonly class RequestLoggingMiddleware implements MiddlewareInterface
{
    /**
     * @param LoggerInterface $logger Logger for recording HTTP request access metrics.
     */
    public function __construct(
        private LoggerInterface $logger,
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $startTime = microtime(true);
        $method = $request->getMethod();
        $path = $request->getUri()->getPath();

        try {
            $response = $handler->handle($request);
        } catch (Throwable $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            $message = sprintf('HTTP %s %s failed with exception (%0.2fms)', $method, $path, $durationMs);
            $context = $this->buildContext($request, $method, $path, 500, $durationMs);
            $context['exception'] = $e;

            $this->logger->error($message, $context);

            throw $e;
        }

        $durationMs = round((microtime(true) - $startTime) * 1000, 2);
        $statusCode = $response->getStatusCode();

        $message = sprintf('HTTP %s %s responded %d (%0.2fms)', $method, $path, $statusCode, $durationMs);
        $context = $this->buildContext($request, $method, $path, $statusCode, $durationMs);

        if ($statusCode >= 500) {
            $this->logger->error($message, $context);
        } else {
            $this->logger->info($message, $context);
        }

        return $response;
    }

    /**
     * Builds structured log context for HTTP request access metrics.
     *
     * @param ServerRequestInterface $request    Incoming HTTP request.
     * @param string                 $method     HTTP request method.
     * @param string                 $path       HTTP request URI path.
     * @param int                    $statusCode HTTP response status code.
     * @param float                  $durationMs Request execution duration in milliseconds.
     *
     * @return array<string, mixed> Structured log context map.
     */
    private function buildContext(ServerRequestInterface $request, string $method, string $path, int $statusCode, float $durationMs): array
    {
        $context = [
            'method' => $method,
            'path' => $path,
            'status_code' => $statusCode,
            'duration_ms' => $durationMs,
            'memory_peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
        ];

        $clientIp = $this->resolveClientIp($request);
        if ($clientIp !== null) {
            $context['client_ip'] = $clientIp;
        }

        $userAgent = $request->getHeaderLine('User-Agent');
        if ($userAgent !== '') {
            $context['user_agent'] = $userAgent;
        }

        $identity = $request->getAttribute('auth_identity');
        if ($identity instanceof IdentityInterface) {
            $context['user_id'] = $identity->getIdentifier();
        }

        return $context;
    }

    /**
     * Resolves the client IP address from request headers or server parameters.
     *
     * @param ServerRequestInterface $request Incoming HTTP request.
     *
     * @return string|null Resolved client IP address.
     */
    private function resolveClientIp(ServerRequestInterface $request): ?string
    {
        return ClientIpResolver::resolve($request);
    }
}
