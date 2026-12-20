<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Config;

use Lucasbmmn\Framework\Infrastructure\Config\Dotenv;
use PHPUnit\Framework\TestCase;

final class DotenvTest extends TestCase
{
    public function testParseBasicKeyValuePairs(): void
    {
        $content = <<<'ENV'
            APP_ENV=production
            APP_DEBUG=false
            APP_PORT=8000
            EMPTY_VAL=
            ENV;
        $vars = Dotenv::parse($content);

        self::assertSame('production', $vars['APP_ENV']);
        self::assertSame('false', $vars['APP_DEBUG']);
        self::assertSame('8000', $vars['APP_PORT']);
        self::assertSame('', $vars['EMPTY_VAL']);
    }

    public function testParseQuotedValuesAndEscapes(): void
    {
        $content = <<<'ENV'
            SINGLE='literal value'
            DOUBLE="escaped\nnewline"
            DOUBLE_QUOTES="quote: \"hello\""
            EMPTY_SINGLE=''
            EMPTY_DOUBLE=""
            ENV;
        $vars = Dotenv::parse($content);

        self::assertSame('literal value', $vars['SINGLE']);
        self::assertSame("escaped\nnewline", $vars['DOUBLE']);
        self::assertSame('quote: "hello"', $vars['DOUBLE_QUOTES']);
        self::assertSame('', $vars['EMPTY_SINGLE']);
        self::assertSame('', $vars['EMPTY_DOUBLE']);
    }

    public function testParseCommentsAndWhitespace(): void
    {
        $content = <<<'ENV'
            # Full line comment
               # Indented comment

            APP_KEY=secret_key # Inline comment
            #COMMENTED_LINE=value
            COLOR=#ffffff
            QUOTED_WITH_HASH="value # not a comment"
            SINGLE_WITH_HASH='single # not a comment'
            ENV;
        $content .= "\n  TRIMMED_KEY   =   trimmed_value   ";

        $vars = Dotenv::parse($content);

        self::assertSame('secret_key', $vars['APP_KEY']);
        self::assertArrayNotHasKey('COMMENTED_LINE', $vars);
        self::assertSame('#ffffff', $vars['COLOR']);
        self::assertSame('value # not a comment', $vars['QUOTED_WITH_HASH']);
        self::assertSame('single # not a comment', $vars['SINGLE_WITH_HASH']);
        self::assertSame('trimmed_value', $vars['TRIMMED_KEY']);
    }

    public function testLoadPopulatesEnvAndServer(): void
    {
        $tempFile = sys_get_temp_dir() . '/test_load_' . uniqid() . '.env';
        file_put_contents($tempFile, "LOAD_KEY_1=hello\nLOAD_KEY_2=world\n");

        try {
            $vars = Dotenv::load($tempFile);

            self::assertSame('hello', $vars['LOAD_KEY_1']);
            self::assertSame('world', $vars['LOAD_KEY_2']);
            self::assertSame('hello', $_ENV['LOAD_KEY_1']);
            self::assertSame('world', $_SERVER['LOAD_KEY_2']);
        } finally {
            unlink($tempFile);
            unset($_ENV['LOAD_KEY_1'], $_SERVER['LOAD_KEY_2']);
        }
    }

    public function testLoadReturnsEmptyArrayWhenFileNotFound(): void
    {
        $vars = Dotenv::load('/non/existent/path/.env');
        self::assertSame([], $vars);
    }
}
