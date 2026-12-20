<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Database;

use Lucasbmmn\Framework\Infrastructure\Database\Exception\DatabaseException;

/**
 * Contract for executing SQL queries and retrieving data or affected row counts.
 */
interface QueryExecutorInterface
{
    /**
     * Executes a SQL query and returns a single row as an associative array.
     *
     * @param string               $sql    SQL query with optional placeholders.
     * @param array<string, mixed> $params Parameter bindings.
     *
     * @return array<string, mixed> Associative array of column names and values, or empty array if no row matched.
     *
     * @throws DatabaseException If query execution fails.
     */
    public function executeQueryOne(string $sql, array $params = []): array;

    /**
     * Executes a SQL query and returns all matching rows as an array of associative arrays.
     *
     * @param string               $sql    SQL query with optional placeholders.
     * @param array<string, mixed> $params Parameter bindings.
     *
     * @return list<array<string, mixed>> List of matching row associative arrays.
     *
     * @throws DatabaseException If query execution fails.
     */
    public function executeQuery(string $sql, array $params = []): array;

    /**
     * Executes a SQL query and returns the value of the first column of the first row.
     *
     * @param string               $sql    SQL query with optional placeholders.
     * @param array<string, mixed> $params Parameter bindings.
     *
     * @return bool|float|int|string|null Scalar column value, or null/false if no result.
     *
     * @throws DatabaseException If query execution fails.
     */
    public function executeScalar(string $sql, array $params = []): bool|float|int|string|null;

    /**
     * Executes a non-query SQL statement (INSERT, UPDATE, DELETE) and returns the number of affected rows.
     *
     * @param string               $sql    SQL statement to execute.
     * @param array<string, mixed> $params Parameter bindings.
     *
     * @return int Number of rows affected by the statement.
     *
     * @throws DatabaseException If statement execution fails.
     */
    public function executeNonQuery(string $sql, array $params = []): int;

    /**
     * Returns the ID of the last inserted row or sequence value.
     *
     * @param string|null $name Name of the sequence object (if applicable).
     *
     * @return false|int|string Last insert ID as string or integer, or false on failure.
     *
     * @throws DatabaseException If retrieval fails.
     */
    public function getLastInsertId(?string $name = null): false|int|string;
}
