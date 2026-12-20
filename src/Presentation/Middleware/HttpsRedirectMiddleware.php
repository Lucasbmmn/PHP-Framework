<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Security\Property\HttpsProperties;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Middleware that enforces HTTPS by redirecting insecure HTTP requests and attaching HSTS headers.
 *
 * Uses 308 Permanent Redirect by default to preserve HTTP methods and payloads on redirected API calls.
 * Supports reverse proxy TLS termination headers (e.g. X-Forwarded-Proto) to prevent redirect loops.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc9110#section-15.4.9 RFC 9110: Status Code 308.
 * @see https://datatracker.ietf.org/doc/html/rfc6797 RFC 6797: HTTP Strict Transport Security.
 */
final readonly class HttpsRedirectMiddleware implements MiddlewareInterface
{
    /**
     * @param HttpsProperties          $properties      HTTPS and HSTS configuration properties.
     * @param ResponseFactoryInterface $responseFactory Factory for creating redirect responses.
     * @param LoggerInterface          $logger          Logger for recording HTTPS redirects.
     */
    public function __construct(
        private HttpsProperties $properties,
        private ResponseFactoryInterface $responseFactory,
        private LoggerInterface $logger,
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->properties->isForceHttps()) {
            return $handler->handle($request);
        }

        if (!$this->isHttps($request)) {
            $uri = $request->getUri()->withScheme('https');
            if ($uri->getPort() === 80) {
                $uri = $uri->withPort(null);
            }

            $targetUrl = (string) $uri;
            $statusCode = $this->properties->getStatusCode();
            $this->logger->info('Insecure request redirected to HTTPS', [
                'target_url' => $targetUrl,
                'status_code' => $statusCode->value,
            ]);

            return $this->responseFactory
                ->createResponse($statusCode->value)
                ->withHeader('Location', $targetUrl);
        }

        $response = $handler->handle($request);

        if ($this->properties->isHsts() && !$response->hasHeader('Strict-Transport-Security')) {
            $hsts = "max-age={$this->properties->getHstsMaxAge()}";
            if ($this->properties->isHstsIncludeSubDomains()) {
                $hsts .= '; includeSubDomains';
            }
            if ($this->properties->isHstsPreload()) {
                $hsts .= '; preload';
            }

            $response = $response->withHeader('Strict-Transport-Security', $hsts);
        }

        return $response;
    }

    /**
     * Determines whether the given request was made securely over HTTPS.
     *
     * @param ServerRequestInterface $request The incoming server request.
     *
     * @return bool True if the request scheme is HTTPS or proxied over HTTPS.
     */
    private function isHttps(ServerRequestInterface $request): bool
    {
        if ($request->getUri()->getScheme() === 'https') {
            return true;
        }

        if ($this->properties->isCheckProxyHeaders()) {
            $proto = $request->getHeaderLine('X-Forwarded-Proto');
            if ($proto !== '') {
                $parts = explode(',', $proto);
                if (strtolower(trim($parts[0])) === 'https') {
                    return true;
                }
            }

            $ssl = strtolower($request->getHeaderLine('X-Forwarded-Ssl'));
            if ($ssl === 'on' || $ssl === '1') {
                return true;
            }

            $frontEnd = strtolower($request->getHeaderLine('Front-End-Https'));
            if ($frontEnd === 'on' || $frontEnd === '1') {
                return true;
            }
        }

        return false;
    }
}
