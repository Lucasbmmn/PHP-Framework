<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Database\Property;

use Lucasbmmn\Framework\Infrastructure\Database\Property\MySqlDatabaseProperties;
use PDO;
use PHPUnit\Framework\TestCase;

final class MySqlDatabasePropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new MySqlDatabaseProperties(
            host: '127.0.0.1',
            database: 'app_db',
            username: 'root',
        );

        self::assertSame('127.0.0.1', $props->getHost());
        self::assertSame('app_db', $props->getDatabase());
        self::assertSame('root', $props->getUsername());
        self::assertSame('3306', $props->getPort());
        self::assertSame('', $props->getPassword());
        self::assertSame('utf8mb4', $props->getCharset());
        self::assertSame([], $props->getOptions());
        self::assertSame(1000.0, $props->getSlowQueryThresholdMs());
    }

    public function testCustomValues(): void
    {
        $options = [PDO::ATTR_TIMEOUT => 5];
        $props = new MySqlDatabaseProperties(
            host: 'localhost',
            database: 'custom_db',
            username: 'admin',
            port: '3307',
            password: 'custom_password',
            charset: 'latin1',
            options: $options,
            slowQueryThresholdMs: 250.0,
        );

        self::assertSame('localhost', $props->getHost());
        self::assertSame('3307', $props->getPort());
        self::assertSame('custom_db', $props->getDatabase());
        self::assertSame('admin', $props->getUsername());
        self::assertSame('custom_password', $props->getPassword());
        self::assertSame('latin1', $props->getCharset());
        self::assertSame($options, $props->getOptions());
        self::assertSame(250.0, $props->getSlowQueryThresholdMs());
    }
}
