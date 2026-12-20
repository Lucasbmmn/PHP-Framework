# Database & Transactions

The framework provides a database abstraction layer built on top of PHP Data Objects (PDO) with automatic parameter binding, execution profiling, query logging, and transactional closures.

---

## Architecture Overview

```mermaid
classDiagram
    class QueryExecutorInterface {
        <<interface>>
        +executeQueryOne(sql, params) array
        +executeQuery(sql, params) array
        +executeScalar(sql, params) string|int|float|bool|null
        +executeNonQuery(sql, params) int
        +getLastInsertId(name) string|int|false
    }

    class TransactionManagerInterface {
        <<interface>>
        +executeTransaction(callback) mixed
    }

    class DatabaseInterface {
        <<interface>>
    }

    QueryExecutorInterface <|-- DatabaseInterface
    TransactionManagerInterface <|-- DatabaseInterface
    DatabaseInterface <|.. PdoDatabase
```

---

## Configuring Database Connection

Configure your database credentials in `config/config.php`:

```php
'database' => [
    'mysql' => [
        'host'     => $env->getString('DB_HOST', '127.0.0.1'),
        'port'     => $env->getString('DB_PORT', '3306'),
        'database' => $env->getString('DB_NAME', 'my_app_db'),
        'username' => $env->getString('DB_USER', 'db_user'),
        'password' => $env->getString('DB_PASSWORD', 'secret'),
        'charset'  => $env->getString('DB_CHARSET', 'utf8mb4'), // default: utf8mb4
        'options'  => [ // optional custom PDO driver attributes
            PDO::ATTR_TIMEOUT => 5,
        ],
    ],
],
```

The DI container automatically instantiates [`DatabaseInterface`](../src/Infrastructure/Database/DatabaseInterface.php) (implemented by [`PdoDatabase`](../src/Infrastructure/Database/PdoDatabase.php)) and makes it available for injection into your repositories and DAOs.

---

## Executing Queries

Inject `DatabaseInterface` into your repository or service classes:

```php
namespace App\User\Repository;

use Lucasbmmn\Framework\Infrastructure\Database\DatabaseInterface;

final readonly class UserRepository implements UserRepositoryInterface
{
    public function __construct(
        private DatabaseInterface $db,
    ) {}

    /**
     * Fetch all matching records via executeQuery().
     * @return list<array<string, mixed>>
     */
    public function findAllActive(int $limit = 50): array
    {
        return $this->db->executeQuery(
            'SELECT id, email, first_name, last_name, created_at FROM users WHERE is_active = :active LIMIT :limit',
            [
                'active' => 1,
                'limit'  => $limit,
            ]
        );
    }

    /**
     * Fetch a single record via executeQueryOne() (returns array or empty array).
     * @return array<string, mixed>
     */
    public function findById(int $id): array
    {
        return $this->db->executeQueryOne(
            'SELECT id, email, first_name, last_name FROM users WHERE id = :id',
            ['id' => $id]
        );
    }

    /**
     * Fetch a single scalar value via executeScalar() (e.g. COUNT, MAX).
     */
    public function countUsers(): int
    {
        return (int) $this->db->executeScalar(
            'SELECT COUNT(*) FROM users WHERE is_active = 1'
        );
    }

    /**
     * Execute an INSERT / UPDATE / DELETE statement via executeNonQuery().
     * @return int Number of affected rows
     */
    public function updateStatus(int $userId, bool $isActive): int
    {
        return $this->db->executeNonQuery(
            'UPDATE users SET is_active = :is_active WHERE id = :id',
            [
                'id'        => $userId,
                'is_active' => (int) $isActive,
            ]
        );
    }

    /**
     * Create a new user and return the generated ID.
     */
    public function create(string $email, string $firstName, string $lastName): int
    {
        $this->db->executeNonQuery(
            'INSERT INTO users (email, first_name, last_name, created_at) VALUES (:email, :first_name, :last_name, NOW())',
            [
                'email'      => $email,
                'first_name' => $firstName,
                'last_name'  => $lastName,
            ]
        );

        return (int) $this->db->getLastInsertId();
    }
}
```

---

## Transaction Management

`TransactionManagerInterface` provides `executeTransaction()`. It accepts a callable closure, automatically begins a PDO transaction, commits upon successful completion, and safely rolls back and re-throws if any exception occurs:

```php
namespace App\Order\Service;

use Lucasbmmn\Framework\Infrastructure\Database\DatabaseInterface;

final readonly class OrderService
{
    public function __construct(
        private DatabaseInterface $db,
    ) {}

    public function processOrder(int $userId, array $items, float $totalAmount): mixed
    {
        return $this->db->executeTransaction(function (DatabaseInterface $db) use ($userId, $items, $totalAmount) {
            // Step 1: Create Order
            $db->executeNonQuery(
                'INSERT INTO orders (user_id, total_amount, status, created_at) VALUES (:user_id, :total, "pending", NOW())',
                ['user_id' => $userId, 'total' => $totalAmount]
            );

            // Step 2: Update stock and insert line items
            foreach ($items as $item) {
                $db->executeNonQuery(
                    'UPDATE inventory SET stock = stock - :qty WHERE product_id = :product_id AND stock >= :qty',
                    ['product_id' => $item['product_id'], 'qty' => $item['quantity']]
                );

                $db->executeNonQuery(
                    'INSERT INTO order_items (product_id, quantity, price) VALUES (:product_id, :qty, :price)',
                    [
                        'product_id' => $item['product_id'],
                        'qty'        => $item['quantity'],
                        'price'      => $item['price'],
                    ]
                );
            }

            return true;
        });
    }
}
```
