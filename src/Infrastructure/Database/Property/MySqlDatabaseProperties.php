<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Database\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for MySQL database connections.
 */
#[Property('database.mysql')]
final readonly class MySqlDatabaseProperties
{
    /**
     * @param string                   $host                 Database host address.
     * @param string                   $database             Database schema name.
     * @param string                   $username             Database authentication user.
     * @param string                   $port                 Database server port (defaults to '3306').
     * @param string                   $password             Database authentication password.
     * @param string                   $charset              Database connection character set.
     * @param array<int|string, mixed> $options              PDO driver-specific options.
     * @param float                    $slowQueryThresholdMs Execution duration threshold in milliseconds before a query is flagged as slow.
     */
    public function __construct(
        private string $host,
        private string $database,
        private string $username,
        private string $port = '3306',
        private string $password = '',
        private string $charset = 'utf8mb4',
        private array $options = [],
        private float $slowQueryThresholdMs = 1000.0,
    ) {}

    public function getHost(): string
    {
        return $this->host;
    }

    public function getPort(): string
    {
        return $this->port;
    }

    public function getDatabase(): string
    {
        return $this->database;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function getCharset(): string
    {
        return $this->charset;
    }

    /**
     * @return array<int|string, mixed>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    public function getSlowQueryThresholdMs(): float
    {
        return $this->slowQueryThresholdMs;
    }
}
