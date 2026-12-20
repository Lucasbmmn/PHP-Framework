<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Logging;

use InvalidArgumentException;
use Lucasbmmn\Framework\Infrastructure\Logging\Enum\LogFormatEnum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LogFormatEnumTest extends TestCase
{
    public function testIsJsonAndIsText(): void
    {
        self::assertTrue(LogFormatEnum::JSON->isJson());
        self::assertFalse(LogFormatEnum::JSON->isText());

        self::assertTrue(LogFormatEnum::TEXT->isText());
        self::assertFalse(LogFormatEnum::TEXT->isJson());
    }

    public function testFromString(): void
    {
        self::assertSame(LogFormatEnum::JSON, LogFormatEnum::fromString('json'));
        self::assertSame(LogFormatEnum::JSON, LogFormatEnum::fromString('JSON'));
        self::assertSame(LogFormatEnum::TEXT, LogFormatEnum::fromString('text'));
        self::assertSame(LogFormatEnum::TEXT, LogFormatEnum::fromString('TEXT'));
        self::assertSame(LogFormatEnum::TEXT, LogFormatEnum::fromString('txt'));
    }

    #[DataProvider('invalidLogFormatProvider')]
    public function testFromStringThrowsExceptionOnInvalidValue(?string $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Unknown log format '$input'. Supported formats: json, text.");

        LogFormatEnum::fromString($input);
    }

    /**
     * @return array<string, array{0: string|null}>
     */
    public static function invalidLogFormatProvider(): iterable
    {
        return [
            'null' => [null],
            'empty string' => [''],
            'whitespace only' => ['   '],
            'unknown format' => ['unknown'],
            'unsupported xml' => ['xml'],
        ];
    }
}
