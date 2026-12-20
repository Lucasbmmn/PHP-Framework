<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Config;

use Lucasbmmn\Framework\Infrastructure\Config\Env;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    private Env $env;

    #[Override]
    protected function setUp(): void
    {
        $baseDir = '/var/www/app';
        $this->env = new Env($baseDir, [
            'STR_VAR' => 'hello_world',
            'EMPTY_STR' => '',
            'BOOL_TRUE' => 'true',
            'BOOL_ONE' => '1',
            'BOOL_YES' => 'yes',
            'BOOL_ON' => 'on',
            'BOOL_FALSE' => 'false',
            'BOOL_ZERO' => '0',
            'BOOL_NO' => 'no',
            'BOOL_OFF' => 'off',
            'INT_POSITIVE' => '42',
            'INT_NEGATIVE' => '-100',
            'INT_ZERO' => '0',
            'INT_INVALID' => 'invalid_number',
            'FLOAT_VAL' => '3.14159',
            'FLOAT_EXP' => '1.5e3',
            'FLOAT_NEGATIVE' => '-0.75',
            'PATH_REL' => 'storage/var/log/app.log',
            'PATH_ABS_UNIX' => '/etc/app/config.json',
            'PATH_ABS_WIN_1' => 'C:\app\logs',
            'PATH_ABS_WIN_2' => 'D:/app/data',
            'ARRAY_CSV' => 'card, sepa , wallet',
            'ARRAY_COLON' => 'read:write:admin',
            'ARRAY_NATIVE' => [' one ', 'two', '', 3],
        ]);
    }

    #[DataProvider('rawGetProvider')]
    public function testGet(string $key, mixed $expected): void
    {
        self::assertSame($expected, $this->env->get($key));
    }

    /**
     * @return array<string, array{0: string, 1: mixed}>
     */
    public static function rawGetProvider(): iterable
    {
        return [
            'existing string key' => ['STR_VAR', 'hello_world'],
            'empty string key' => ['EMPTY_STR', ''],
            'non-existent key' => ['NON_EXISTENT', null],
        ];
    }

    #[DataProvider('stringProvider')]
    public function testGetString(string $key, ?string $default, ?string $expected): void
    {
        self::assertSame($expected, $this->env->getString($key, $default));
    }

    /**
     * @return array<string, array{0: string, 1: ?string, 2: ?string}>
     */
    public static function stringProvider(): iterable
    {
        return [
            'existing value' => ['STR_VAR', 'default', 'hello_world'],
            'empty string preserved' => ['EMPTY_STR', 'default', ''],
            'missing with default' => ['NON_EXISTENT', 'default_val', 'default_val'],
            'missing with null default' => ['NON_EXISTENT', null, null],
            'missing with empty default' => ['NON_EXISTENT', '', ''],
        ];
    }

    #[DataProvider('boolProvider')]
    public function testGetBool(string $key, ?bool $default, ?bool $expected): void
    {
        self::assertSame($expected, $this->env->getBool($key, $default));
    }

    /**
     * @return array<string, array{0: string, 1: ?bool, 2: ?bool}>
     */
    public static function boolProvider(): iterable
    {
        return [
            'true string' => ['BOOL_TRUE', false, true],
            '1 string' => ['BOOL_ONE', false, true],
            'yes string' => ['BOOL_YES', false, true],
            'on string' => ['BOOL_ON', false, true],
            'false string' => ['BOOL_FALSE', true, false],
            '0 string' => ['BOOL_ZERO', true, false],
            'no string' => ['BOOL_NO', true, false],
            'off string' => ['BOOL_OFF', true, false],
            'empty string is false' => ['EMPTY_STR', true, false],
            'missing with true default' => ['NON_EXISTENT', true, true],
            'missing with false default' => ['NON_EXISTENT', false, false],
            'missing with null default' => ['NON_EXISTENT', null, null],
        ];
    }

    #[DataProvider('intProvider')]
    public function testGetInt(string $key, ?int $default, ?int $expected): void
    {
        self::assertSame($expected, $this->env->getInt($key, $default));
    }

    /**
     * @return array<string, array{0: string, 1: ?int, 2: ?int}>
     */
    public static function intProvider(): iterable
    {
        return [
            'positive int' => ['INT_POSITIVE', 0, 42],
            'negative int' => ['INT_NEGATIVE', 0, -100],
            'zero int' => ['INT_ZERO', 99, 0],
            'invalid int casts to 0' => ['INT_INVALID', 99, 0],
            'empty string uses default' => ['EMPTY_STR', 999, 999],
            'missing with default' => ['NON_EXISTENT', 500, 500],
            'missing with null default' => ['NON_EXISTENT', null, null],
        ];
    }

    #[DataProvider('floatProvider')]
    public function testGetFloat(string $key, ?float $default, ?float $expected): void
    {
        self::assertSame($expected, $this->env->getFloat($key, $default));
    }

    /**
     * @return array<string, array{0: string, 1: ?float, 2: ?float}>
     */
    public static function floatProvider(): iterable
    {
        return [
            'standard float' => ['FLOAT_VAL', 0.0, 3.14159],
            'exponential float' => ['FLOAT_EXP', 0.0, 1500.0],
            'negative float' => ['FLOAT_NEGATIVE', 0.0, -0.75],
            'empty string uses default' => ['EMPTY_STR', 12.34, 12.34],
            'missing with default' => ['NON_EXISTENT', 9.99, 9.99],
            'missing with null default' => ['NON_EXISTENT', null, null],
        ];
    }

    #[DataProvider('pathProvider')]
    public function testGetPath(string $key, ?string $default, ?string $expected): void
    {
        self::assertSame($expected, $this->env->getPath($key, $default));
    }

    /**
     * @return array<string, array{0: string, 1: ?string, 2: ?string}>
     */
    public static function pathProvider(): iterable
    {
        return [
            'relative path prepends baseDir' => ['PATH_REL', null, '/var/www/app/storage/var/log/app.log'],
            'absolute unix path unchanged' => ['PATH_ABS_UNIX', null, '/etc/app/config.json'],
            'windows absolute backslash path' => ['PATH_ABS_WIN_1', null, 'C:\app\logs'],
            'windows absolute forward slash path' => ['PATH_ABS_WIN_2', null, 'D:/app/data'],
            'missing with null default' => ['NON_EXISTENT', null, null],
            'missing with relative default' => ['NON_EXISTENT', 'fallback', '/var/www/app/fallback'],
            'empty string falls back to default' => ['EMPTY_STR', 'fallback', '/var/www/app/fallback'],
        ];
    }
}
