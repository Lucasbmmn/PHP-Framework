<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Infrastructure\Database\DatabaseInterface;
use Lucasbmmn\Framework\Infrastructure\Database\Exception\DatabaseException;
use Lucasbmmn\Framework\Infrastructure\Database\PdoDatabase;
use Lucasbmmn\Framework\Infrastructure\Database\Property\MySqlDatabaseProperties;
use Lucasbmmn\Framework\Infrastructure\Database\QueryExecutorInterface;
use Lucasbmmn\Framework\Infrastructure\Database\TransactionManagerInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

use function DI\get;

return [
    DatabaseInterface::class => static function (ContainerInterface $c) {
        /** @var MySqlDatabaseProperties $properties */
        $properties = $c->get(MySqlDatabaseProperties::class);

        $defaultOptions = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $options = $properties->getOptions() + $defaultOptions;

        /** @var LoggerInterface $logger */
        $logger = $c->get(LoggerInterface::class);

        try {
            $pdo = new PDO(
                dsn: sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    $properties->getHost(),
                    $properties->getPort(),
                    $properties->getDatabase(),
                    $properties->getCharset(),
                ),
                username: $properties->getUsername(),
                password: $properties->getPassword(),
                options: $options,
            );
        } catch (PDOException $e) {
            $logger->critical('Failed to establish database connection', [
                'host' => $properties->getHost(),
                'port' => $properties->getPort(),
                'database' => $properties->getDatabase(),
                'exception' => $e,
            ]);

            throw new DatabaseException($e->getMessage(), (int) $e->getCode(), $e);
        }

        /** @codeCoverageIgnoreStart */
        return new PdoDatabase(
            pdo: $pdo,
            logger: $logger,
            slowQueryThresholdMs: $properties->getSlowQueryThresholdMs(),
        );

        /** @codeCoverageIgnoreEnd */
    },

    QueryExecutorInterface::class => get(DatabaseInterface::class),
    TransactionManagerInterface::class => get(DatabaseInterface::class),
];
