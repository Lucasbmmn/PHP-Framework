<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Database;

use Lucasbmmn\Framework\Infrastructure\Database\Exception\DatabaseException;
use Override;
use PDO;
use PDOException;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Generic PDO implementation of {@see DatabaseInterface}.
 *
 * Provides parameter binding, query execution profiling, automatic transaction
 * management with rollback handling, and structured logging for any PDO-compatible connection.
 */
final readonly class PdoDatabase implements DatabaseInterface
{
    /**
     * @param PDO             $pdo                  Active PDO connection instance.
     * @param LoggerInterface $logger               PSR-3 logger for query profiling and errors.
     * @param float           $slowQueryThresholdMs Duration threshold in milliseconds to log warning.
     */
    public function __construct(
        private PDO $pdo,
        private LoggerInterface $logger,
        private float $slowQueryThresholdMs = 1000.0,
    ) {}

    #[Override]
    public function executeQueryOne(string $sql, array $params = []): array
    {
        return $this->profileQuery($sql, $params, function () use ($sql, $params): array {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();

            /** @var array<string, mixed> */
            return is_array($result) ? $result : [];
        });
    }

    #[Override]
    public function executeQuery(string $sql, array $params = []): array
    {
        return $this->profileQuery($sql, $params, function () use ($sql, $params): array {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            /** @var list<array<string, mixed>> */
            return $stmt->fetchAll();
        });
    }

    #[Override]
    public function executeScalar(string $sql, array $params = []): false|int|string|null
    {
        return $this->profileQuery($sql, $params, function () use ($sql, $params) {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchColumn();
        });
    }

    #[Override]
    public function executeNonQuery(string $sql, array $params = []): int
    {
        return $this->profileQuery($sql, $params, function () use ($sql, $params): int {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->rowCount();
        });
    }

    #[Override]
    public function getLastInsertId(?string $name = null): false|string
    {
        try {
            return $this->pdo->lastInsertId($name);
        } catch (PDOException $e) {
            $this->logger->error('Failed to get last insert ID', ['exception' => $e]);

            throw new DatabaseException($e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    #[Override]
    public function executeTransaction(callable $callback): mixed
    {
        $this->logger->debug('Beginning database transaction');

        try {
            $this->pdo->beginTransaction();
            $result = $callback($this);
            $this->pdo->commit();
            $this->logger->debug('Committed database transaction');

            return $result;
        } catch (Throwable $e) {
            if ($e instanceof PDOException) {
                $this->logger->error('Rolling back database transaction due to database error', [
                    'exception' => $e,
                ]);
            } else {
                $this->logger->debug('Rolling back database transaction', [
                    'reason' => $e->getMessage(),
                ]);
            }

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e instanceof PDOException) {
                throw new DatabaseException($e->getMessage(), (int) $e->getCode(), $e);
            }

            throw $e;
        }
    }

    /**
     * Executes a query callback while measuring execution time and logging performance.
     *
     * @template T
     *
     * @param string               $sql      SQL statement for logging.
     * @param array<string, mixed> $params   Bound parameter values for logging.
     * @param callable(): T        $callback Closure executing the query statement.
     *
     * @return T
     *
     * @throws DatabaseException If the query execution throws a PDOException.
     */
    private function profileQuery(string $sql, array $params, callable $callback): mixed
    {
        $startTime = microtime(true);

        try {
            $result = $callback();
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            $logContext = [
                'sql' => $sql,
                'duration_ms' => $durationMs,
                'params' => $params,
            ];

            if ($durationMs >= $this->slowQueryThresholdMs) {
                $this->logger->warning('Slow SQL query detected', $logContext);
            } else {
                $this->logger->debug('Executed SQL query', $logContext);
            }

            return $result;
        } catch (PDOException $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            $this->logger->error('Database query failed', [
                'sql' => $sql,
                'duration_ms' => $durationMs,
                'params' => $params,
                'exception' => $e,
            ]);

            throw new DatabaseException($e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}
