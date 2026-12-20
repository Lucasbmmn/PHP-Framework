<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Property;

use Lucasbmmn\Framework\Presentation\Property\QueryParserProperties;
use PHPUnit\Framework\TestCase;

final class QueryParserPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new QueryParserProperties();

        self::assertTrue($props->isParseRepeatedKeys());
        self::assertTrue($props->isParseJson());
    }

    public function testCustomValues(): void
    {
        $props = new QueryParserProperties(
            parseRepeatedKeys: false,
            parseJson: false,
        );

        self::assertFalse($props->isParseRepeatedKeys());
        self::assertFalse($props->isParseJson());
    }
}
