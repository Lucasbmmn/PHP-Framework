<?php

declare(strict_types=1);

namespace Tests\Unit\Property;

use Lucasbmmn\Framework\Property\ConfigPathResolver;
use Override;
use PHPUnit\Framework\TestCase;

final class ConfigPathResolverTest extends TestCase
{
    private ConfigPathResolver $resolver;

    #[Override]
    protected function setUp(): void
    {
        $this->resolver = new ConfigPathResolver();
    }

    public function testResolveClassScopeReturnsRootWhenPrefixNullOrEmpty(): void
    {
        $config = ['foo' => 'bar'];
        self::assertSame($config, $this->resolver->resolveClassScope($config, null));
        self::assertSame($config, $this->resolver->resolveClassScope($config, ''));
    }

    public function testResolveClassScopeReturnsScopedArrayWhenFound(): void
    {
        $config = [
            'app' => [
                'name' => 'MyApp',
            ],
        ];
        self::assertSame(['name' => 'MyApp'], $this->resolver->resolveClassScope($config, 'app'));
    }

    public function testResolveClassScopeReturnsRootWhenPrefixNotFoundOrNotArray(): void
    {
        $config = [
            'app' => 'scalar_value',
        ];
        self::assertSame($config, $this->resolver->resolveClassScope($config, 'non_existent'));
        self::assertSame($config, $this->resolver->resolveClassScope($config, 'app'));
    }

    public function testGetValueByPathDirectKey(): void
    {
        $data = ['foo' => 'bar'];
        $found = false;
        $val = $this->resolver->getValueByPath($data, 'foo', $found);
        self::assertTrue($found);
        self::assertSame('bar', $val);
    }

    public function testGetValueByPathDotNotation(): void
    {
        $data = [
            'database' => [
                'connection' => [
                    'host' => '127.0.0.1',
                ],
            ],
        ];
        $found = false;
        $val = $this->resolver->getValueByPath($data, 'database.connection.host', $found);
        self::assertTrue($found);
        self::assertSame('127.0.0.1', $val);
    }

    public function testGetValueByPathNotFoundReturnsNull(): void
    {
        $data = [
            'database' => [
                'host' => '127.0.0.1',
            ],
        ];
        $found = false;
        $val = $this->resolver->getValueByPath($data, 'database.connection.host', $found);
        self::assertFalse($found);
        self::assertNull($val);
    }
}
