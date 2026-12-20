<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Http\Exception;

use Lucasbmmn\Framework\Infrastructure\Http\Exception\HttpClientException;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistry;
use PHPUnit\Framework\TestCase;

final class HttpClientExceptionTest extends TestCase
{
    public function testPropertiesAndGetters(): void
    {
        $exception = new HttpClientException(
            message: 'Upstream payment gateway timeout',
            method: 'POST',
            url: 'https://api.example.com/v1/payments',
            upstreamStatusCode: 504,
            responseBody: '{"error":"Gateway Timeout"}',
        );

        self::assertSame('Upstream payment gateway timeout', $exception->getMessage());
        self::assertSame('POST', $exception->getMethod());
        self::assertSame('https://api.example.com/v1/payments', $exception->getUrl());
        self::assertSame(504, $exception->getUpstreamStatusCode());
        self::assertSame('{"error":"Gateway Timeout"}', $exception->getResponseBody());
    }

    public function testMappedByExceptionHandlerRegistry(): void
    {
        $exception = new HttpClientException(
            message: 'Upstream service failed',
            method: 'GET',
            url: 'https://api.example.com/data',
        );

        $registry = new ExceptionHandlerRegistry();
        $mapping = $registry->resolve($exception);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::BAD_GATEWAY, $mapping->getStatus());
        self::assertSame('UPSTREAM_HTTP_ERROR', $mapping->getErrorCode());
    }
}
