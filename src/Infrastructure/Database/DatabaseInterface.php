<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Database;

/**
 * Unified database contract combining query execution and transaction management.
 */
interface DatabaseInterface extends QueryExecutorInterface, TransactionManagerInterface {}
