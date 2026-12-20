<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Database;

use Lucasbmmn\Framework\Exception\FrameworkExceptionInterface;
use Lucasbmmn\Framework\Infrastructure\Database\Exception\DatabaseException;
use Lucasbmmn\Framework\Infrastructure\Database\PdoDatabase;
use Override;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

final class PdoDatabaseTest extends TestCase
{
    private PDO $pdo;
    private PdoDatabase $database;

    #[Override]
    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $this->pdo->exec('CREATE TABLE test_users (id INTEGER PRIMARY KEY, name TEXT, age INTEGER)');
        $this->database = new PdoDatabase($this->pdo, new NullLogger());
    }

    public function testExecuteNonQueryAndQueryOne(): void
    {
        $rowsInserted = $this->database->executeNonQuery(
            'INSERT INTO test_users (id, name, age) VALUES (:id, :name, :age)',
            ['id' => 1, 'name' => 'Alice', 'age' => 30],
        );
        self::assertSame(1, $rowsInserted);

        $user = $this->database->executeQueryOne(
            'SELECT * FROM test_users WHERE id = :id',
            ['id' => 1],
        );
        self::assertSame('Alice', $user['name']);
        self::assertSame(30, $user['age']);
    }

    public function testGetLastInsertId(): void
    {
        $this->database->executeNonQuery(
            'INSERT INTO test_users (name, age) VALUES (:name, :age)',
            ['name' => 'Charlie', 'age' => 28],
        );

        $lastId = $this->database->getLastInsertId();
        self::assertSame('1', (string) $lastId);

        $this->database->executeNonQuery(
            'INSERT INTO test_users (name, age) VALUES (:name, :age)',
            ['name' => 'David', 'age' => 35],
        );

        $lastId2 = $this->database->getLastInsertId();
        self::assertSame('2', (string) $lastId2);
    }

    public function testExecuteQueryOneReturnsEmptyArrayWhenNoRowsMatch(): void
    {
        $user = $this->database->executeQueryOne(
            'SELECT * FROM test_users WHERE id = :id',
            ['id' => 999],
        );
        self::assertSame([], $user);
    }

    public function testExecuteQuery(): void
    {
        $this->database->executeNonQuery('INSERT INTO test_users (id, name, age) VALUES (1, "Alice", 30)');
        $this->database->executeNonQuery('INSERT INTO test_users (id, name, age) VALUES (2, "Bob", 25)');

        $users = $this->database->executeQuery('SELECT * FROM test_users ORDER BY id ASC');
        self::assertCount(2, $users);
        self::assertSame('Alice', $users[0]['name']);
        self::assertSame('Bob', $users[1]['name']);
    }

    public function testExecuteScalar(): void
    {
        $this->database->executeNonQuery('INSERT INTO test_users (id, name, age) VALUES (1, "Alice", 30)');
        $this->database->executeNonQuery('INSERT INTO test_users (id, name, age) VALUES (2, "Bob", 25)');

        $count = $this->database->executeScalar('SELECT COUNT(*) FROM test_users');
        self::assertSame(2, $count);

        $missingName = $this->database->executeScalar('SELECT name FROM test_users WHERE id = 999');
        self::assertFalse($missingName);
    }

    public function testExecuteTransactionCommitsOnSuccess(): void
    {
        $result = $this->database->executeTransaction(function () {
            $this->database->executeNonQuery('INSERT INTO test_users (id, name, age) VALUES (1, "Alice", 30)');

            return $this->database->executeScalar('SELECT name FROM test_users WHERE id = 1');
        });

        self::assertSame('Alice', $result);
        $count = $this->database->executeScalar('SELECT COUNT(*) FROM test_users');
        self::assertSame(1, $count);
    }

    public function testExecuteTransactionRollsBackOnException(): void
    {
        try {
            $this->database->executeTransaction(function (): never {
                $this->database->executeNonQuery('INSERT INTO test_users (id, name, age) VALUES (1, "Alice", 30)');

                throw new RuntimeException('Transaction aborted intentionally');
            });
        } catch (RuntimeException $e) {
            self::assertSame('Transaction aborted intentionally', $e->getMessage());
        }

        $count = $this->database->executeScalar('SELECT COUNT(*) FROM test_users');
        self::assertSame(0, $count);
    }

    public function testExecuteTransactionRollsBackAndWrapsPdoException(): void
    {
        $this->expectException(DatabaseException::class);
        $this->expectExceptionMessageIs('PDO transaction failure');

        $this->database->executeTransaction(static function (): void {
            throw new PDOException('PDO transaction failure', 500);
        });
    }

    public function testQueryFailureLogsErrorAndRethrows(): void
    {
        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('error')
            ->with(
                self::stringContains('Database query failed'),
                self::callback(static fn (array $context) => isset($context['sql']) && $context['sql'] === 'SELECT * FROM non_existent_table'),
            );

        $database = new PdoDatabase($this->pdo, $mockLogger);

        try {
            $database->executeQuery('SELECT * FROM non_existent_table');
            self::fail('Expected DatabaseException was not thrown.');
        } catch (DatabaseException $e) {
            self::assertInstanceOf(PDOException::class, $e->getPrevious());
        }
    }

    public function testQueryFailureThrowsFrameworkDatabaseException(): void
    {
        $this->expectException(DatabaseException::class);
        $this->expectException(FrameworkExceptionInterface::class);
        $this->database->executeQuery('SELECT * FROM non_existent_table');
    }

    public function testGetLastInsertIdThrowsDatabaseExceptionOnPdoException(): void
    {
        $mockPdo = self::createStub(PDO::class);
        $mockPdo->method('lastInsertId')
            ->willThrowException(new PDOException('Driver error', 500));

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('error')
            ->with('Failed to get last insert ID', self::callback(static fn (array $ctx) => isset($ctx['exception'])));

        $db = new PdoDatabase($mockPdo, $mockLogger);

        $this->expectException(DatabaseException::class);
        $this->expectExceptionCode(500);
        $db->getLastInsertId();
    }

    public function testSlowQueryLogsWarning(): void
    {
        $mockPdo = self::createStub(PDO::class);
        $mockStmt = self::createStub(PDOStatement::class);
        $mockStmt->method('fetch')->willReturn(['id' => 1]);

        $mockPdo->method('prepare')->willReturnCallback(static function () use ($mockStmt) {
            usleep(1_050_000); // 1.05s to trigger >= 1000ms duration check

            return $mockStmt;
        });

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('warning')
            ->with(
                'Slow SQL query detected',
                self::callback(static fn (array $ctx) => isset($ctx['duration_ms']) && $ctx['duration_ms'] >= 1000),
            );

        $db = new PdoDatabase($mockPdo, $mockLogger);
        $result = $db->executeQueryOne('SELECT * FROM heavy_table');
        self::assertSame(['id' => 1], $result);
    }

    public function testCustomSlowQueryThresholdLogsWarning(): void
    {
        $mockPdo = self::createStub(PDO::class);
        $mockStmt = self::createStub(PDOStatement::class);
        $mockStmt->method('fetch')->willReturn(['id' => 1]);

        $mockPdo->method('prepare')->willReturnCallback(static function () use ($mockStmt) {
            usleep(25_000); // 25ms to trigger >= 20ms threshold

            return $mockStmt;
        });

        $mockLogger = $this->createMock(LoggerInterface::class);
        $mockLogger->expects(self::once())
            ->method('warning')
            ->with(
                'Slow SQL query detected',
                self::callback(static fn (array $ctx) => isset($ctx['duration_ms']) && $ctx['duration_ms'] >= 20),
            );

        $db = new PdoDatabase($mockPdo, $mockLogger, slowQueryThresholdMs: 20.0);
        $result = $db->executeQueryOne('SELECT * FROM custom_slow_table');
        self::assertSame(['id' => 1], $result);
    }
}
