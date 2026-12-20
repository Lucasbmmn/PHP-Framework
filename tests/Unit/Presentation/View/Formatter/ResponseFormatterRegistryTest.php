<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\View\Formatter;

use GuzzleHttp\Psr7\Response;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterRegistry;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterStrategyInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class ResponseFormatterRegistryTest extends TestCase
{
    public function testRoutesToSupportingFormatter(): void
    {
        $jsonFormatter = $this->createMock(ResponseFormatterStrategyInterface::class);
        $jsonFormatter->expects(self::once())
            ->method('supports')
            ->with('json')
            ->willReturn(true);
        $jsonFormatter->expects(self::once())
            ->method('format')
            ->with(['data'], HttpStatus::OK, [])
            ->willReturn(new Response(200));

        $htmlFormatter = self::createStub(ResponseFormatterStrategyInterface::class);

        $registry = new ResponseFormatterRegistry(new NullLogger(), [$jsonFormatter, $htmlFormatter]);
        $response = $registry->format(['data'], 'json');

        self::assertSame(200, $response->getStatusCode());
    }

    public function testThrowsInvalidArgumentExceptionWhenFormatUnsupported(): void
    {
        $defaultFormatter = $this->createMock(ResponseFormatterStrategyInterface::class);
        $defaultFormatter->expects(self::once())
            ->method('supports')
            ->with('xml')
            ->willReturn(false);

        $registry = new ResponseFormatterRegistry(new NullLogger(), [$defaultFormatter]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Unsupported response format 'xml'.");

        $registry->format(['data'], 'xml');
    }

    public function testThrowsLogicExceptionWhenNoFormattersRegistered(): void
    {
        $registry = new ResponseFormatterRegistry(new NullLogger(), []);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('No response formatters registered in registry.');

        $registry->format(['data'], 'json');
    }

    public function testSupportsReturnsTrueWhenFormatterSupportsFormat(): void
    {
        $jsonFormatter = $this->createMock(ResponseFormatterStrategyInterface::class);
        $jsonFormatter->expects(self::once())
            ->method('supports')
            ->with('application/json')
            ->willReturn(true);

        $registry = new ResponseFormatterRegistry(new NullLogger(), [$jsonFormatter]);
        self::assertTrue($registry->supports('application/json'));
    }

    public function testSupportsReturnsFalseWhenNoFormatterSupportsFormat(): void
    {
        $jsonFormatter = $this->createMock(ResponseFormatterStrategyInterface::class);
        $jsonFormatter->expects(self::once())
            ->method('supports')
            ->with('application/xml')
            ->willReturn(false);

        $registry = new ResponseFormatterRegistry(new NullLogger(), [$jsonFormatter]);
        self::assertFalse($registry->supports('application/xml'));
    }

    public function testSupportsReturnsFalseWhenRegistryIsEmpty(): void
    {
        $registry = new ResponseFormatterRegistry(new NullLogger(), []);
        self::assertFalse($registry->supports('json'));
    }
}
