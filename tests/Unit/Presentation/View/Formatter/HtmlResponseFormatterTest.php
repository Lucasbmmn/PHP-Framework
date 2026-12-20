<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\View\Formatter;

use GuzzleHttp\Psr7\HttpFactory;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\View\Formatter\HtmlResponseFormatter;
use Lucasbmmn\Framework\Presentation\View\Renderer\ViewRendererInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stringable;

final class HtmlResponseFormatterTest extends TestCase
{
    public function testSupportsHtmlFormats(): void
    {
        $viewRenderer = self::createStub(ViewRendererInterface::class);
        $formatter = new HtmlResponseFormatter(new HttpFactory(), $viewRenderer);

        self::assertTrue($formatter->supports('html'));
        self::assertTrue($formatter->supports('HTML'));
        self::assertTrue($formatter->supports('htm'));
        self::assertTrue($formatter->supports('text/html'));
        self::assertTrue($formatter->supports('application/xhtml+xml'));
        self::assertFalse($formatter->supports('json'));
    }

    #[DataProvider('directDataPayloadProvider')]
    public function testFormatRendersDirectPayload(mixed $data, string $expectedHtml): void
    {
        $viewRenderer = self::createStub(ViewRendererInterface::class);
        $formatter = new HtmlResponseFormatter(new HttpFactory(), $viewRenderer);

        $response = $formatter->format($data, HttpStatus::OK);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame($expectedHtml, (string) $response->getBody());
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function directDataPayloadProvider(): iterable
    {
        $stringable = new class implements Stringable {
            #[Override]
            public function __toString(): string
            {
                return '<span>Stringable Object</span>';
            }
        };

        return [
            'direct html string' => ['<h1>Hello</h1>', '<h1>Hello</h1>'],
            'integer payload' => [12345, '12345'],
            'float payload' => [3.14, '3.14'],
            'stringable object' => [$stringable, '<span>Stringable Object</span>'],
            'null payload' => [null, ''],
            'array payload' => [['key' => 'value'], '{"key":"value"}'],
        ];
    }

    public function testFormatDelegatesToViewRendererWhenTemplateProvided(): void
    {
        $viewRenderer = $this->createMock(ViewRendererInterface::class);
        $viewRenderer->expects(self::once())
            ->method('render')
            ->with('page.tpl', ['name' => 'John'], 'smarty')
            ->willReturn('<p>Hello John</p>');

        $formatter = new HtmlResponseFormatter(new HttpFactory(), $viewRenderer);

        $response = $formatter->format(
            data: ['name' => 'John'],
            status: HttpStatus::OK,
            options: ['template' => 'page.tpl', 'engine' => 'smarty'],
        );

        self::assertSame('<p>Hello John</p>', (string) $response->getBody());
    }
}
