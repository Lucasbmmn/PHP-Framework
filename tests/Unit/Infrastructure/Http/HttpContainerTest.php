<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Http;

use DI\ContainerBuilder;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Lucasbmmn\Framework\Infrastructure\Http\Property\HttpClientProperties;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface as PsrClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;

final class HttpContainerTest extends TestCase
{
    public function testHttpContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Http/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            'config' => [
                'http' => [
                    'timeout' => 12,
                    'enable_retry' => true,
                    'max_retries' => 4,
                ],
            ],
            HttpClientProperties::class => new HttpClientProperties(
                timeout: 12,
                enableRetry: true,
                maxRetries: 4,
            ),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        self::assertInstanceOf(ClientInterface::class, $container->get(ClientInterface::class));
        self::assertInstanceOf(PsrClientInterface::class, $container->get(PsrClientInterface::class));
        self::assertInstanceOf(HandlerStack::class, $container->get(HandlerStack::class));
        self::assertInstanceOf(ResponseFactoryInterface::class, $container->get(ResponseFactoryInterface::class));
        self::assertInstanceOf(RequestFactoryInterface::class, $container->get(RequestFactoryInterface::class));
        self::assertInstanceOf(ServerRequestFactoryInterface::class, $container->get(ServerRequestFactoryInterface::class));
        self::assertInstanceOf(StreamFactoryInterface::class, $container->get(StreamFactoryInterface::class));
        self::assertInstanceOf(UploadedFileFactoryInterface::class, $container->get(UploadedFileFactoryInterface::class));
        self::assertInstanceOf(UriFactoryInterface::class, $container->get(UriFactoryInterface::class));
    }

    public function testClientWithRetryDisabled(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Http/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions($definitions);
        $builder->addDefinitions([
            HttpClientProperties::class => new HttpClientProperties(
                timeout: 10,
                enableRetry: false,
            ),
        ]);
        $container = $builder->build();

        $client = $container->get(ClientInterface::class);
        self::assertInstanceOf(ClientInterface::class, $client);
    }

    public function testClientRetriesOnServerError(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Http/container.php';
        self::assertIsArray($definitions);

        $mock = new MockHandler([
            new Response(500, [], 'Internal Server Error'),
            new Response(200, [], 'OK'),
        ]);

        $builder = new ContainerBuilder();
        $builder->addDefinitions($definitions);
        $builder->addDefinitions([
            HttpClientProperties::class => new HttpClientProperties(
                timeout: 5,
                enableRetry: true,
                maxRetries: 2,
                retryDelayMs: 0,
            ),
            HandlerStack::class => HandlerStack::create($mock),
        ]);
        $container = $builder->build();

        /** @var ClientInterface $client */
        $client = $container->get(ClientInterface::class);
        $response = $client->request('GET', 'http://localhost/test');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('OK', (string) $response->getBody());
    }

    public function testClientRetriesOnThrowableException(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Http/container.php';
        self::assertIsArray($definitions);

        $request = new Request('GET', 'http://localhost/test');
        $mock = new MockHandler([
            new ConnectException('Connection failed', $request),
            new Response(200, [], 'Recovered'),
        ]);

        $builder = new ContainerBuilder();
        $builder->addDefinitions($definitions);
        $builder->addDefinitions([
            HttpClientProperties::class => new HttpClientProperties(
                timeout: 5,
                enableRetry: true,
                maxRetries: 2,
                retryDelayMs: 0,
            ),
            HandlerStack::class => HandlerStack::create($mock),
        ]);
        $container = $builder->build();

        /** @var ClientInterface $client */
        $client = $container->get(ClientInterface::class);
        $response = $client->request('GET', 'http://localhost/test');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Recovered', (string) $response->getBody());
    }

    public function testClientStopsRetryingWhenMaxRetriesExceeded(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Http/container.php';
        self::assertIsArray($definitions);

        $mock = new MockHandler([
            new Response(500),
            new Response(500),
            new Response(500),
        ]);

        $builder = new ContainerBuilder();
        $builder->addDefinitions($definitions);
        $builder->addDefinitions([
            HttpClientProperties::class => new HttpClientProperties(
                timeout: 5,
                enableRetry: true,
                maxRetries: 2,
                retryDelayMs: 0,
            ),
            HandlerStack::class => HandlerStack::create($mock),
        ]);
        $container = $builder->build();

        /** @var ClientInterface $client */
        $client = $container->get(ClientInterface::class);
        $response = $client->request('GET', 'http://localhost/test', ['http_errors' => false]);

        self::assertSame(500, $response->getStatusCode());
    }

    public function testClientDoesNotRetryOnSuccessOrClientError(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Http/container.php';
        self::assertIsArray($definitions);

        $mock = new MockHandler([
            new Response(404, [], 'Not Found'),
        ]);

        $builder = new ContainerBuilder();
        $builder->addDefinitions($definitions);
        $builder->addDefinitions([
            HttpClientProperties::class => new HttpClientProperties(
                timeout: 5,
                enableRetry: true,
                maxRetries: 2,
                retryDelayMs: 0,
            ),
            HandlerStack::class => HandlerStack::create($mock),
        ]);
        $container = $builder->build();

        /** @var ClientInterface $client */
        $client = $container->get(ClientInterface::class);
        $response = $client->request('GET', 'http://localhost/test', ['http_errors' => false]);

        self::assertSame(404, $response->getStatusCode());
    }
}
