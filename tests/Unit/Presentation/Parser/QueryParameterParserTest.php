<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Parser;

use Lucasbmmn\Framework\Presentation\Parser\QueryParameterParser;
use Lucasbmmn\Framework\Presentation\Property\QueryParserProperties;
use Override;
use PHPUnit\Framework\TestCase;

final class QueryParameterParserTest extends TestCase
{
    private QueryParameterParser $parser;

    #[Override]
    protected function setUp(): void
    {
        $this->parser = new QueryParameterParser(new QueryParserProperties());
    }

    public function testParseEmptyQueryReturnsEmptyArray(): void
    {
        self::assertSame([], $this->parser->parse(''));
        self::assertSame([], $this->parser->parse('?'));
    }

    public function testParseStandardKeyValuePairs(): void
    {
        $result = $this->parser->parse('page=1&limit=20&sort=desc');

        self::assertSame([
            'page' => '1',
            'limit' => '20',
            'sort' => 'desc',
        ], $result);
    }

    public function testParseRepeatedKeysIntoArray(): void
    {
        $result = $this->parser->parse('query=1&query=2&query=3');

        self::assertSame([
            'query' => ['1', '2', '3'],
        ], $result);
    }

    public function testParseRepeatedKeysWithNestedBrackets(): void
    {
        $result = $this->parser->parse('filter[status]=active&filter[status]=pending');

        self::assertSame([
            'filter' => [
                'status' => ['active', 'pending'],
            ],
        ], $result);
    }

    public function testParseStandardBracketNotation(): void
    {
        $result = $this->parser->parse('tags[]=php&tags[]=docker&user[name]=Alice');

        self::assertSame([
            'tags' => ['php', 'docker'],
            'user' => ['name' => 'Alice'],
        ], $result);
    }

    public function testParseJsonArrayValues(): void
    {
        $result = $this->parser->parse('query=[1,2]&names=["alice","bob"]&empty=[]');

        self::assertSame([
            'query' => [1, 2],
            'names' => ['alice', 'bob'],
            'empty' => [],
        ], $result);
    }

    public function testParseJsonObjectValues(): void
    {
        $result = $this->parser->parse('config={"debug":true,"level":2}');

        self::assertSame([
            'config' => [
                'debug' => true,
                'level' => 2,
            ],
        ], $result);
    }

    public function testParseCommaContainingStringsPreservedAsStrings(): void
    {
        $result = $this->parser->parse('message=hello,%20world&tags=php,tdd');

        self::assertSame([
            'message' => 'hello, world',
            'tags' => 'php,tdd',
        ], $result);
    }

    public function testParseDecodesUrlEncodingAndPlusesCorrectly(): void
    {
        $result = $this->parser->parse('q=hello+world&q=foo%20bar');

        self::assertSame([
            'q' => ['hello world', 'foo bar'],
        ], $result);
    }

    public function testParseValuelessParameters(): void
    {
        $result = $this->parser->parse('flag&other=1');

        self::assertSame([
            'flag' => '',
            'other' => '1',
        ], $result);
    }

    public function testParseRepeatedKeysCanBeDisabled(): void
    {
        $parser = new QueryParameterParser(new QueryParserProperties(parseRepeatedKeys: false));
        $result = $parser->parse('query=1&query=2');

        // Standard parse_str behavior: last value overwrites
        self::assertSame([
            'query' => '2',
        ], $result);
    }

    public function testParseJsonCanBeDisabled(): void
    {
        $parser = new QueryParameterParser(new QueryParserProperties(parseJson: false));
        $result = $parser->parse('query=[1,2]');

        self::assertSame([
            'query' => '[1,2]',
        ], $result);
    }

    public function testParseConsecutiveAmpersandsSkipsEmptyParts(): void
    {
        $result = $this->parser->parse('page=1&&limit=20&');

        self::assertSame([
            'page' => '1',
            'limit' => '20',
        ], $result);
    }
}
