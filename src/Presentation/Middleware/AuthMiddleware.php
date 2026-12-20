<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Presentation\Property\RoutingProperties;
use Lucasbmmn\Framework\Security\Authentication\AuthenticatorInterface;
use Lucasbmmn\Framework\Security\Property\SecurityProperties;
use Lucasbmmn\Framework\Util\ClientIpResolver;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Middleware that enforces authentication against configured route rules and populates identity context.
 *
 * Supports whitelist and blacklist path evaluation, optional authentication for public endpoints,
 * and redirect responses for browser-initiated requests when unauthenticated.
 */
final readonly class AuthMiddleware implements MiddlewareInterface
{
    /**
     * @param AuthenticatorInterface   $authenticator      Authenticator used to resolve user identity from the request.
     * @param SecurityProperties       $securityProperties Security configuration settings (whitelist, blacklist, redirects).
     * @param ResponseFactoryInterface $responseFactory    Factory for generating redirect responses.
     * @param RoutingProperties        $routingProperties  Routing configuration for path prefix resolution.
     * @param LoggerInterface          $logger             Logger for recording authentication decisions and failures.
     */
    public function __construct(
        private AuthenticatorInterface $authenticator,
        private SecurityProperties $securityProperties,
        private ResponseFactoryInterface $responseFactory,
        private RoutingProperties $routingProperties,
        private LoggerInterface $logger,
    ) {}

    /**
     * @throws UnauthorizedException When authentication fails on a protected route and no redirect is performed.
     */
    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        $this->logger->debug('Processing authentication check', ['path' => $path]);

        if ($this->isAuthRequired($path)) {
            try {
                $identity = $this->authenticator->authenticate($request);
                $this->logger->info('Authentication successful', [
                    'path' => $path,
                    'user_id' => $identity->getIdentifier(),
                    'roles' => $identity->getRoles(),
                ]);
                $request = $request->withAttribute('auth_identity', $identity);
            } catch (UnauthorizedException $e) {
                $context = [
                    'path' => $path,
                    'reason' => $e->getMessage(),
                ];
                $clientIp = ClientIpResolver::resolve($request);
                if ($clientIp !== null) {
                    $context['client_ip'] = $clientIp;
                }
                $userAgent = $request->getHeaderLine('User-Agent');
                if ($userAgent !== '') {
                    $context['user_agent'] = $userAgent;
                }

                $this->logger->warning('Authentication failed for protected path', $context);

                if ($this->isHtmlRequest($request)) {
                    $redirectUrl = $this->securityProperties->getRedirectUrl();
                    if ($redirectUrl !== null && $redirectUrl !== '') {
                        $targetUrl = $this->resolveRedirectUrl($redirectUrl);

                        return $this->responseFactory->createResponse(HttpStatus::FOUND->value)
                            ->withHeader('Location', $targetUrl);
                    }
                }

                throw $e;
            }
        } elseif ($this->authenticator->supports($request)) {
            // Optional authentication: populate context if token exists, but do not block if missing/invalid
            try {
                $identity = $this->authenticator->authenticate($request);
                $this->logger->debug('Optional authentication resolved identity for public path', [
                    'path' => $path,
                    'user_id' => $identity->getIdentifier(),
                    'roles' => $identity->getRoles(),
                ]);
                $request = $request->withAttribute('auth_identity', $identity);
            } catch (UnauthorizedException) {
                $this->logger->debug('Public route accessed without valid auth header', ['path' => $path]);
            }
        }

        return $handler->handle($request);
    }

    /**
     * Determines whether the given request path requires mandatory authentication.
     *
     * @param string $path Normalized request URI path.
     *
     * @return bool True if authentication is strictly required.
     */
    private function isAuthRequired(string $path): bool
    {
        if ($this->securityProperties->isDefaultRequired()) {
            // Default required: auth required UNLESS path matches whitelist
            $isAuthRequired = array_all($this->securityProperties->getWhitelist(), static fn ($pattern) => !fnmatch($pattern, $path));
        } else {
            // Default not required: auth NOT required UNLESS path matches blacklist
            $isAuthRequired = array_any($this->securityProperties->getBlacklist(), static fn ($pattern) => fnmatch($pattern, $path));
        }

        return $isAuthRequired;
    }

    /**
     * Resolves the target login redirect URL, incorporating the configured global path prefix if applicable.
     *
     * @param string $loginUrl Target login URL from configuration.
     *
     * @return string Fully qualified or prefixed redirect URL.
     */
    private function resolveRedirectUrl(string $loginUrl): string
    {
        $prefix = $this->routingProperties->getPathPrefix();
        if (preg_match('/^https?:\/\//i', $loginUrl) === 1 || $prefix === '') {
            return $loginUrl;
        }

        return rtrim($prefix, '/') . '/' . ltrim($loginUrl, '/');
    }

    /**
     * Determines whether the incoming request expects an HTML response based on the Accept header.
     *
     * @param ServerRequestInterface $request Incoming HTTP request.
     *
     * @return bool True if the client accepts text/html.
     */
    private function isHtmlRequest(ServerRequestInterface $request): bool
    {
        $accept = strtolower($request->getHeaderLine('Accept'));

        return str_contains($accept, 'text/html');
    }
}
