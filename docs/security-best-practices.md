# Security & Hardening Best Practices

This guide details recommended security practices for hardening applications built with the **Framework**.

---

## 1. Password Hashing with Argon2id

The framework includes `PasswordHasherInterface` with a default implementation using standard state-of-the-art **Argon2id** algorithm (`Argon2idPasswordHasher`).

### Best Practices:
* Always hash passwords before persisting to storage.
* Configure memory and time cost parameters according to your server environment.
* Check if a stored hash needs upgrading when a user logs in (`needsRehash`).

### Implementation Example

```php
namespace App\User\Service;

use App\User\Repository\UserRepositoryInterface;
use Lucasbmmn\Framework\Presentation\Exception\BadRequestException;
use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Security\Password\Exception\InvalidPasswordException;
use Lucasbmmn\Framework\Security\Password\PasswordHasherInterface;

final readonly class AuthService
{
    public function __construct(
        private UserRepositoryInterface $userRepo,
        private PasswordHasherInterface $passwordHasher,
    ) {}

    public function register(string $email, string $plainPassword): int
    {
        // 1. Hash password with Argon2id
        $hashedPassword = $this->passwordHasher->hash($plainPassword);

        return $this->userRepo->create($email, $hashedPassword);
    }

    public function login(string $email, string $plainPassword): array
    {
        $user = $this->userRepo->findByEmail($email);
        if ($user === null) {
            throw new UnauthorizedException('Invalid credentials.');
        }

        // 2. Verify password (throws InvalidPasswordException on mismatch)
        try {
            $this->passwordHasher->verify($plainPassword, $user['password_hash']);
        } catch (InvalidPasswordException) {
            throw new UnauthorizedException('Invalid credentials.');
        }

        // 3. Check for algorithmic rehash if cost parameters were updated
        if ($this->passwordHasher->needsRehash($user['password_hash'])) {
            $newHash = $this->passwordHasher->hash($plainPassword);
            $this->userRepo->updatePasswordHash((int) $user['id'], $newHash);
        }

        return $user;
    }
}
```

---

## 2. Sensitive Data Redaction in Logs

Logs frequently process sensitive payloads (passwords, tokens, API keys, credit card numbers). The framework provides `RedactionProperties` to mask sensitive values automatically before they are written to disk.

### Configuring Redaction Rules in `config/config.php`

```php
'logger' => [
    'name'   => $env->getString('LOG_NAME', 'app'),
    'path'   => $env->getPath('LOG_PATH', 'var/log/app.log'),
    'level'  => $env->getString('LOG_LEVEL', 'info'),
    'format' => $env->getString('LOG_FORMAT', 'json'),

    'redaction' => [
        // HTTP Headers to mask
        'headers' => [
            'Authorization',
            'X-API-Key',
            'Cookie',
            'Set-Cookie',
        ],

        // Query parameters to mask from logged URLs
        'query_params' => [
            'token',
            'secret',
            'api_key',
            'password',
        ],

        // Request/Response body keys to mask in JSON payloads
        'body_keys' => [
            'password',
            'password_confirmation',
            'current_password',
            'credit_card',
            'card_number',
            'cvv',
            'ssn',
        ],

        // Regex patterns for fine-grained string masking (masks matched pattern with [REDACTED_<NAME>])
        'regex_patterns' => [
            'bearer' => '/bearer\s+[a-zA-Z0-9._-]+/i',
        ],
    ],
],
```

---

## 3. Fine-Grained Authorization & Role Checks

Authentication verifies *who* the user is, while authorization checks *what* they are allowed to do.

### Implementing Role-Based Access Control (RBAC)

1. **Define Roles in your typed `IdentityInterface` DTO**:

```php
namespace App\User\Model;

use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use Override;

final readonly class UserIdentity implements IdentityInterface
{
    /**
     * @param list<string> $roles (e.g. ['ROLE_USER', 'ROLE_ADMIN', 'PERMISSION_EDIT_BILLING'])
     */
    public function __construct(
        private int|string $id,
        public string $email,
        private array $roles = ['ROLE_USER'],
    ) {}

    #[Override]
    public function getIdentifier(): int|string { return $this->id; }

    #[Override]
    public function getRoles(): array { return $this->roles; }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('ROLE_ADMIN');
    }
}
```

2. **Enforce Authorization in Controllers**:

```php
namespace App\Controller;

use App\User\Model\UserIdentity;
use App\User\Service\UserServiceInterface;
use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Delete;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterInterface;
use Lucasbmmn\Framework\Validation\RequestHydratorInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[Route('/api/admin/users')]
final readonly class AdminUserController extends BaseController
{
    public function __construct(
        ResponseFactoryInterface $responseFactory,
        RequestHydratorInterface $requestHydrator,
        ResponseFormatterInterface $responseFormatter,
        private UserServiceInterface $userService,
    ) {
        parent::__construct($responseFactory, $requestHydrator, $responseFormatter);
    }

    #[Delete('/{id:\d+}')]
    public function deleteUser(ServerRequestInterface $request): ResponseInterface
    {
        /** @var UserIdentity|null $identity */
        $identity = $request->getAttribute('auth_identity');

        if ($identity === null) {
            return $this->unauthorized();
        }

        // Enforce RBAC permission
        if (!$identity->isAdmin()) {
            return $this->forbidden(['error' => 'You do not have administrative permissions to delete users.']);
        }

        $userId = (int) $request->getAttribute('id');
        $this->userService->deleteUser($userId);

        return $this->noContent();
    }
}
```

---

## 4. SQL Injection Prevention

The framework's `DatabaseInterface` (`PdoDatabase`) exclusively uses prepared statements with parameter binding:

```php
// SAFE: Parameterized prepared statement
$user = $this->db->executeQueryOne(
    'SELECT * FROM users WHERE email = :email AND is_active = :active',
    ['email' => $userEmail, 'active' => 1]
);

// NEVER DO: String concatenation with untrusted input
// $this->db->executeQuery("SELECT * FROM users WHERE email = '$userEmail'"); // VULNERABLE!
```

---

## 5. Preventing Exception Information Leakage

In production, stack traces and file paths can reveal sensitive infrastructure details to attackers.

* In **development** (`APP_DEBUG=true`), `ErrorHandlerMiddleware` returns verbose error messages including line numbers and filenames for rapid debugging.
* In **production** (`APP_DEBUG=false`), `ErrorHandlerMiddleware` automatically masks all internal 500 server errors with a generic message:
  ```json
  {
    "error": "Internal Server Error",
    "message": "An unexpected error occurred.",
    "code": "INTERNAL_SERVER_ERROR"
  }
  ```
  The full trace, exception class, and request parameters are safely logged to your configured log files (`var/log/app.log` or dynamic error dump `var/log/errors/Y-m-d_REQUESTID.log`) tagged with the `X-Request-Id`.

---

## 6. Race Condition Mitigation with Concurrency Locking

In high-concurrency environments, multiple requests can attempt to modify the same resource simultaneously (e.g. coupon redemption, stock deduction, wallet balances).

Use `LockFactoryInterface` to create resource-specific locks and execute critical sections atomically via `synchronize()`:

```php
namespace App\Store\Service;

use DomainException;
use Lucasbmmn\Framework\Exception\ConflictExceptionInterface;
use Lucasbmmn\Framework\Infrastructure\Database\DatabaseInterface;
use Lucasbmmn\Framework\Infrastructure\Lock\LockFactoryInterface;

final class ProductOutOfStockException extends DomainException implements ConflictExceptionInterface {}

final readonly class InventoryService
{
    public function __construct(
        private DatabaseInterface $db,
        private LockFactoryInterface $lockFactory,
    ) {}

    public function claimItem(int $productId, int $userId): void
    {
        $lock = $this->lockFactory->createLock("inventory_product_{$productId}");

        // Synchronize prevents race conditions by acquiring an exclusive OS file lock
        $claimed = $lock->synchronize(function () use ($productId, $userId) {
            $stock = (int) $this->db->executeScalar(
                'SELECT stock FROM products WHERE id = :id',
                ['id' => $productId]
            );

            if ($stock <= 0) {
                return false;
            }

            $this->db->executeNonQuery(
                'UPDATE products SET stock = stock - 1 WHERE id = :id',
                ['id' => $productId]
            );

            $this->db->executeNonQuery(
                'INSERT INTO item_claims (product_id, user_id, claimed_at) VALUES (:pid, :uid, NOW())',
                ['pid' => $productId, 'uid' => $userId]
            );

            return true;
        });

        if (!$claimed) {
            throw new ProductOutOfStockException('Product is currently out of stock.');
        }
    }
}
```
