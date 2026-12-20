<?php

declare(strict_types=1);

namespace Tests\Unit\Util;

use Lucasbmmn\Framework\Util\Path;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PathTest extends TestCase
{
    #[DataProvider('isAbsoluteProvider')]
    public function testIsAbsolute(string $path, bool $expected): void
    {
        self::assertSame($expected, Path::isAbsolute($path));
    }

    public static function isAbsoluteProvider(): iterable
    {
        return [
            'unix absolute' => ['/var/log/app.log', true],
            'unix root' => ['/', true],
            'windows forward slash with drive' => ['C:/xampp/htdocs', true],
            'windows backslash with drive' => ['C:\xampp\htdocs', true],
            'windows network share' => ['\\\server\share', true],
            'relative simple' => ['src', false],
            'relative nested' => ['var/cache/app', false],
            'relative with dot' => ['./src', false],
            'relative with parent' => ['../src', false],
            'empty string' => ['', false],
        ];
    }

    #[DataProvider('resolveProvider')]
    public function testResolve(string $baseDir, string $path, string $expected): void
    {
        self::assertSame($expected, Path::resolve($baseDir, $path));
    }

    public static function resolveProvider(): iterable
    {
        return [
            'relative path without leading slash' => ['/app', 'src', '/app/src'],
            'relative path with leading slash in resolve context' => ['/app/', 'src', '/app/src'],
            'relative path with nested dirs' => ['/app', 'var/cache/app', '/app/var/cache/app'],
            'relative path with windows baseDir' => ['C:\app', 'var\log', 'C:\app/var\log'],
            'already absolute unix path' => ['/app', '/custom/path', '/custom/path'],
            'already absolute windows path' => ['/app', 'D:\custom\path', 'D:\custom\path'],
            'empty path returns empty' => ['/app', '', ''],
        ];
    }
}
