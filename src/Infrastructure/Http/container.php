<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\HttpFactory;
use Lucasbmmn\Framework\Infrastructure\Http\Property\HttpClientProperties;
use Psr\Container\ContainerInterface;
use Psr\Http\Client\ClientInterface as PsrClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;

use function DI\autowire;
use function DI\get;

return [
    RequestFactoryInterface::class => autowire(HttpFactory::class),
    ResponseFactoryInterface::class => autowire(HttpFactory::class),
    ServerRequestFactoryInterface::class => autowire(HttpFactory::class),
    StreamFactoryInterface::class => autowire(HttpFactory::class),
    UploadedFileFactoryInterface::class => autowire(HttpFactory::class),
    UriFactoryInterface::class => autowire(HttpFactory::class),

    HandlerStack::class => static fn () => HandlerStack::create(),

    PsrClientInterface::class => static function (ContainerInterface $c) {
        /** @var HttpClientProperties $properties */
        $properties = $c->get(HttpClientProperties::class);

        /** @var HandlerStack $stack */
        $stack = $c->get(HandlerStack::class);

        if ($properties->isRetryEnabled()) {
            $maxRetries = $properties->getMaxRetries();
            $retryDelayMs = $properties->getRetryDelayMs();
            $stack->push(Middleware::retry(
                decider: static function (int $retries, $request, $response = null, $exception = null) use ($maxRetries): bool {
                    if ($retries >= $maxRetries) {
                        return false;
                    }

                    return $exception instanceof Throwable
                        || ($response instanceof ResponseInterface && $response->getStatusCode() >= 500);
                },
                delay: static fn (int $retries): int => (int) ($retryDelayMs * (2 ** ($retries - 1))),
            ), 'retry');
        }

        return new Client([
            'handler' => $stack,
            'timeout' => $properties->getTimeout(),
        ]);
    },

    ClientInterface::class => get(PsrClientInterface::class),
];
