<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Database;

use DI\ContainerBuilder;
use Lucasbmmn\Framework\Infrastructure\Database\DatabaseInterface;
use Lucasbmmn\Framework\Infrastructure\Database\Exception\DatabaseException;
use Lucasbmmn\Framework\Infrastructure\Database\Property\MySqlDatabaseProperties;
use PDOException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

final class DatabaseContainerTest extends TestCase
{
    public function testDatabaseContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 4) . '/src/Infrastructure/Database/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            'config' => [
                'database' => [
                    'mysql' => [
                        'host' => '127.0.0.1',
                        'port' => '3306',
                        'database' => 'test_db',
                        'username' => 'test_user',
                        'password' => 'test_pass',
                    ],
                ],
            ],
            MySqlDatabaseProperties::class => new MySqlDatabaseProperties(
                host: '127.0.0.1',
                database: 'test_db',
                username: 'test_user',
                port: '3306',
                password: 'test_pass',
            ),
            LoggerInterface::class => new NullLogger(),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        try {
            $db = $container->get(DatabaseInterface::class);
            self::assertInstanceOf(DatabaseInterface::class, $db);
        } catch (Throwable $e) {
            // Database connection failure wrapped in framework DatabaseException
            self::assertInstanceOf(DatabaseException::class, $e);
            self::assertInstanceOf(PDOException::class, $e->getPrevious());
            self::assertNotSame('', $e->getMessage());
        }
    }
}
