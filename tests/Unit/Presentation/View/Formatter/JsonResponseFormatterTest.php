<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\View\Formatter;

use GuzzleHttp\Psr7\HttpFactory;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\View\Formatter\JsonResponseFormatter;
use PHPUnit\Framework\TestCase;

final class JsonResponseFormatterTest extends TestCase
{
    public function testSupportsJsonFormats(): void
    {
        $formatter = new JsonResponseFormatter(new HttpFactory());

        self::assertTrue($formatter->supports('json'));
        self::assertTrue($formatter->supports('JSON'));
        self::assertTrue($formatter->supports('application/json'));
        self::assertTrue($formatter->supports('application/problem+json'));
        self::assertTrue($formatter->supports('text/json'));
        self::assertFalse($formatter->supports('html'));
        self::assertFalse($formatter->supports('xml'));
    }

    public function testFormatCreatesJsonResponseWithSerializedBody(): void
    {
        $formatter = new JsonResponseFormatter(new HttpFactory());
        $response = $formatter->format(['message' => 'Hello <world>!'], HttpStatus::CREATED);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
        self::assertJsonStringEqualsJsonString(
            '{"message":"Hello <world>!"}',
            (string) $response->getBody(),
        );
    }

    public function testFormat204NoContentReturnsEmptyResponse(): void
    {
        $formatter = new JsonResponseFormatter(new HttpFactory());
        $response = $formatter->format(['unused' => 'data'], HttpStatus::NO_CONTENT);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('', (string) $response->getBody());
    }
}
