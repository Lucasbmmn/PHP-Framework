<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Security\Authentication;

use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Util\ClientIpResolver;
use Override;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * Aggregates multiple authenticators, attempting each sequentially until an identity is resolved.
 */
final readonly class CompositeAuthenticator implements AuthenticatorInterface
{
    /** @var list<AuthenticatorInterface> */
    private array $authenticators;

    /**
     * @param iterable<AuthenticatorInterface> $authenticators Collection of authenticators to evaluate in order.
     * @param LoggerInterface                  $logger         Logger for failed authentication attempts.
     * @param string                           $failureMessage Error message thrown when all authenticators reject the request.
     */
    public function __construct(
        iterable $authenticators,
        private LoggerInterface $logger,
        private string $failureMessage = 'Authentication failed: No valid credentials provided.',
    ) {
        $list = [];
        foreach ($authenticators as $authenticator) {
            $list[] = $authenticator;
        }
        $this->authenticators = $list;
    }

    /**
     * @return list<AuthenticatorInterface> Ordered list of configured authenticators.
     */
    public function getAuthenticators(): array
    {
        return $this->authenticators;
    }

    /**
     * Returns a new instance with an additional authenticator appended.
     *
     * @param AuthenticatorInterface $authenticator Authenticator to append.
     *
     * @return self New composite authenticator instance.
     */
    public function withAuthenticator(AuthenticatorInterface $authenticator): self
    {
        return new self([...$this->authenticators, $authenticator], $this->logger, $this->failureMessage);
    }

    #[Override]
    public function supports(ServerRequestInterface $request): bool
    {
        return array_any($this->authenticators, static fn ($authenticator) => $authenticator->supports($request));
    }

    /**
     * @throws UnauthorizedException When no configured authenticator successfully authenticates the request.
     */
    #[Override]
    public function authenticate(ServerRequestInterface $request): IdentityInterface
    {
        foreach ($this->authenticators as $authenticator) {
            if ($authenticator->supports($request)) {
                try {
                    return $authenticator->authenticate($request);
                } catch (UnauthorizedException $e) {
                    $this->logger->debug('Authenticator rejected request', [
                        'authenticator' => $authenticator::class,
                        'reason' => $e->getMessage(),
                    ]);
                }
            }
        }

        $context = [
            'method' => $request->getMethod(),
            'path' => $request->getUri()->getPath(),
            'authenticators' => array_map(static fn ($a) => $a::class, $this->authenticators),
        ];
        $clientIp = ClientIpResolver::resolve($request);
        if ($clientIp !== null) {
            $context['client_ip'] = $clientIp;
        }
        $userAgent = $request->getHeaderLine('User-Agent');
        if ($userAgent !== '') {
            $context['user_agent'] = $userAgent;
        }

        $this->logger->debug('All authenticators rejected request', $context);

        throw new UnauthorizedException($this->failureMessage);
    }
}
