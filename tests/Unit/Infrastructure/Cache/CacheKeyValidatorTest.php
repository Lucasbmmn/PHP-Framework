<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Cache;

use Lucasbmmn\Framework\Infrastructure\Cache\CacheKeyValidator;
use Lucasbmmn\Framework\Infrastructure\Cache\Exception\InvalidCacheKeyException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CacheKeyValidatorTest extends TestCase
{
    private CacheKeyValidator $validator;

    #[Override]
    protected function setUp(): void
    {
        $this->validator = new CacheKeyValidator();
    }

    public function testValidKeysReturnKey(): void
    {
        self::assertSame('validKey', $this->validator->validateKey('validKey'));
        self::assertSame('key_123.test', $this->validator->validateKey('key_123.test'));
        self::assertSame('A-Z_0-9', $this->validator->validateKey('A-Z_0-9'));
    }

    public function testEmptyKeyThrowsException(): void
    {
        $this->expectException(InvalidCacheKeyException::class);
        $this->expectExceptionMessageIs('Cache key cannot be empty.');
        $this->validator->validateKey('');
    }

    #[DataProvider('reservedCharactersProvider')]
    public function testReservedCharactersThrowException(string $char): void
    {
        $key = "bad{$char}key";
        $this->expectException(InvalidCacheKeyException::class);
        $this->expectExceptionMessageIs("Cache key \"$key\" contains reserved characters: {}()/\\@:");
        $this->validator->validateKey($key);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function reservedCharactersProvider(): iterable
    {
        return [
            'open brace' => ['{'],
            'close brace' => ['}'],
            'open parenthesis' => ['('],
            'close parenthesis' => [')'],
            'forward slash' => ['/'],
            'backslash' => ['\\'],
            'at symbol' => ['@'],
            'colon' => [':'],
        ];
    }
}
