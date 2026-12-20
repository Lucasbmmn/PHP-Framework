<?php

declare(strict_types=1);

namespace Tests\Unit\Util;

use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Util\ClientIpResolver;
use PHPUnit\Framework\TestCase;

final class ClientIpResolverTest extends TestCase
{
    public function testResolvesFromXForwardedFor(): void
    {
        $request = new ServerRequest('GET', '/')
            ->withHeader('X-Forwarded-For', '203.0.113.195, 70.41.3.18');

        $ip = ClientIpResolver::resolve($request);
        self::assertSame('203.0.113.195', $ip);
    }

    public function testResolvesFromRemoteAddr(): void
    {
        $request = new ServerRequest('GET', '/', [], null, '1.1', [
            'REMOTE_ADDR' => '192.168.1.100',
        ]);

        $ip = ClientIpResolver::resolve($request);
        self::assertSame('192.168.1.100', $ip);
    }

    public function testReturnsNullWhenNotPresent(): void
    {
        $request = new ServerRequest('GET', '/');

        $ip = ClientIpResolver::resolve($request);
        self::assertNull($ip);
    }
}
