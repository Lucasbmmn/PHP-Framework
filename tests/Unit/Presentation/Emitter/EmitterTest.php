<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Emitter;

use GuzzleHttp\Psr7\Response;
use Lucasbmmn\Framework\Presentation\Emitter\Emitter;
use PHPUnit\Framework\TestCase;

final class EmitterTest extends TestCase
{
    public function testEmitOutputsBodyFor200Response(): void
    {
        $response = new Response(
            status: 200,
            headers: ['Content-Type' => 'text/plain'],
            body: 'Hello, World!',
        );

        $emitter = new Emitter();

        ob_start();
        $emitter->emit($response);
        $output = ob_get_clean();

        self::assertSame('Hello, World!', $output);
    }

    public function testEmitSuppressesBodyFor204NoContent(): void
    {
        $response = new Response(
            status: 204,
            headers: ['X-Custom-Header' => 'value'],
            body: 'Should not be emitted',
        );

        $emitter = new Emitter();

        ob_start();
        $emitter->emit($response);
        $output = ob_get_clean();

        self::assertSame('', $output);
    }
}
