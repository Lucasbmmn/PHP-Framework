# Security & Authentication

The framework provides an extensible, multi-strategy authentication layer, password hashing facilities ([`PasswordHasherInterface`](../src/Security/Password/PasswordHasherInterface.php)), and Cross-Origin Resource Sharing (CORS) handler.

---

## Authentication Architecture

Authentication is executed inside [`AuthMiddleware`](../src/Presentation/Middleware/AuthMiddleware.php), which evaluates route permissions against whitelist/blacklist rules and delegates credential extraction and validation to [`AuthenticatorInterface`](../src/Security/Authentication/AuthenticatorInterface.php).

```mermaid
flowchart TD
    Req([PSR-7 ServerRequest]) --> AuthMiddleware[AuthMiddleware]
    AuthMiddleware --> CheckWhitelist{Is URI Whitelisted?}
    CheckWhitelist -->|Yes| PassToNext[Pass to Next Middleware]
    CheckWhitelist -->|No| CompositeAuth[CompositeAuthenticator]
    
    subgraph Authenticators
        CompositeAuth --> Bearer[BearerTokenAuthenticator]
        CompositeAuth --> ApiKey[ApiKeyAuthenticator]
        CompositeAuth --> Cookie[CookieAuthenticator]
    end

    Bearer -->|Valid Token| SetIdentity[Attach Identity to Request Attribute 'auth_identity']
    ApiKey -->|Valid Key| SetIdentity
    Cookie -->|Valid Cookie| SetIdentity
    
    SetIdentity --> PassToNext
    CompositeAuth -->|All Authenticators Failed| Throw[Throw UnauthorizedException HTTP 401]
```

---

## Configuring Security

Security settings are configured in `config/config.php`:

```php
'security' => [
    'cors' => [
        'allow_origin'  => '*',
        'allow_methods' => 'GET, POST, PUT, DELETE, PATCH, OPTIONS',
        'allow_headers' => 'Content-Type, Authorization, X-API-Key, X-Request-Id',
    ],
    'password' => [
        'argon2id' => [
            'memory_cost' => 65536, // 64 MB in KiB
            'time_cost'   => 4,     // 4 iterations
            'threads'     => 1,     // 1 thread
        ],
    ],
    'auth' => [
        'default_required' => true,
        'whitelist' => [
            '/api/ping',
            '/api/auth/login',
            '/api/auth/register',
            '/public/*',
        ],
        'blacklist' => [],
        'redirect_url' => '/api/auth/login',
        'bearer' => [
            'enabled' => true,
        ],
        'api_key' => [
            'header_name' => 'X-API-Key',
            'enabled'     => true,
        ],
        'cookie' => [
            'name'    => 'access_token',
            'enabled' => true,
        ],
    ],
],
```

---

## Built-in Authenticators & Extensibility

The framework includes three standard authenticators combined inside `CompositeAuthenticator`:

1. **`BearerTokenAuthenticator`**: Extracts Bearer token from the `Authorization: Bearer <token>` HTTP header. Enabled by default (`security.auth.bearer.enabled`).
2. **`ApiKeyAuthenticator`**: Extracts API keys from the header defined in `security.auth.api_key.header_name` (default: `X-API-Key`). Enabled by default (`security.auth.api_key.enabled`).
3. **`CookieAuthenticator`**: Extracts session/auth tokens from the cookie defined in `security.auth.cookie.name` (default: `access_token`). Enabled by default (`security.auth.cookie.enabled`).

### Custom Authenticators & Dynamic Resolution

`CompositeAuthenticator` is modular and dynamically resolved:
- **Strict DI & Fail-Fast**: When an authenticator is enabled in configuration, its corresponding validator interface must be registered in the DI container. If missing, the container immediately throws a `LogicException` at boot time to prevent subtle security bypasses or misconfigurations. If an authentication strategy is not needed, disable it explicitly in configuration (`enabled: false`).
- Custom authenticators can be easily registered in the DI container by providing an array or iterable under `'security.authenticators'`:
  ```php
  'security.authenticators' => [
      \DI\get(MyCustomOAuthAuthenticator::class),
  ],
  ```
- `CompositeAuthenticator` is immutable and provides `withAuthenticator(AuthenticatorInterface $authenticator)` to append strategies programmatically.

---

## HTTP Cookie Management

The framework provides a clean, SOLID-compliant cookie management system under `Lucasbmmn\Framework\Presentation\Cookie`:

- **`Cookie`**: Immutable value object representing RFC 6265 cookie attributes. Defaults to secure settings (`Path: '/'`, `HttpOnly: true`, `Secure: true`, `SameSite: Lax`).
- **`SetCookieFormatterInterface`**: Formats `Cookie` objects into RFC 6265 / RFC 7231 `Set-Cookie` header strings.
- **`ResponseCookieManagerInterface`**: Attaches or expires cookies directly on PSR-7 `ResponseInterface`.

### Setting a Cookie on Login

In your login controller:

```php
use Lucasbmmn\Framework\Presentation\Cookie\Cookie;
use Lucasbmmn\Framework\Presentation\Cookie\ResponseCookieManagerInterface;
use Psr\Http\Message\ResponseInterface;

final class AuthController
{
    public function __construct(
        private ResponseCookieManagerInterface $cookieManager,
    ) {}

    public function login(ResponseInterface $response): ResponseInterface
    {
        // 1. Generate session token and store hash in database...
        $rawSessionToken = bin2hex(random_bytes(32));

        // 2. Create secure session cookie (7-day TTL)
        $cookie = new Cookie(
            name: 'access_token',
            value: $rawSessionToken,
            maxAge: 86400 * 7, // 7 days
        );

        // 3. Attach to PSR-7 response
        return $this->cookieManager->setCookie($response, $cookie);
    }

    public function logout(ResponseInterface $response): ResponseInterface
    {
        // Expire cookie in client browser (Max-Age=0, Expires=1970-01-01)
        return $this->cookieManager->expireCookie($response, 'access_token');
    }
}
```

---

## Typed Identity DTO (`IdentityInterface`)

The `IdentityInterface` is intentionally minimal, only declaring identity and role retrieval methods:

```php
namespace Lucasbmmn\Framework\Security\Authentication;

interface IdentityInterface
{
    public function getIdentifier(): string|int;
    public function getRoles(): array;
}
```

### Creating Your Concrete Identity DTO

In your application, implement `IdentityInterface` with a strongly-typed DTO containing your domain-specific user fields (such as `email`, `name`, `tenantId`, etc.) rather than relying on loose untyped attribute arrays:

```php
namespace App\User\Model;

use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use Override;

final readonly class UserIdentity implements IdentityInterface
{
    /**
     * @param int|string $id
     * @param string $email
     * @param string $fullName
     * @param list<string> $roles (e.g. ['ROLE_USER', 'ROLE_ADMIN'])
     */
    public function __construct(
        private int|string $id,
        public string $email,
        public string $fullName,
        private array $roles = ['ROLE_USER'],
    ) {}

    #[Override]
    public function getIdentifier(): int|string
    {
        return $this->id;
    }

    #[Override]
    public function getRoles(): array
    {
        return $this->roles;
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles, true);
    }
}
```

---

## Implementing Authentication Validators

To integrate your application authentication logic, implement the corresponding validator interface and register it in `src/**/container.php`.

> [!NOTE]
> The examples below illustrate typical implementations using JWT decoding and database lookup. You can implement these interfaces using whichever method your project requires.

### 1. Example: Bearer Token Validator (`BearerTokenValidatorInterface`)

```php
namespace App\Security;

use App\User\Model\UserIdentity;
use Lucasbmmn\Framework\Security\Authentication\BearerTokenValidatorInterface;
use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use Override;

final readonly class JwtTokenValidator implements BearerTokenValidatorInterface
{
    public function __construct(
        private JwtService $jwtService,
    ) {}

    #[Override]
    public function validateToken(string $token): ?IdentityInterface
    {
        $payload = $this->jwtService->decode($token);
        if ($payload === null) {
            return null; // Invalid or expired token
        }

        return new UserIdentity(
            id: (int) $payload['sub'],
            email: (string) $payload['email'],
            fullName: (string) $payload['name'],
            roles: (array) ($payload['roles'] ?? ['ROLE_USER'])
        );
    }
}
```

### 2. Example: API Key Validator (`ApiKeyValidatorInterface`)

```php
namespace App\Security;

use App\User\Model\ApiClientIdentity;
use Lucasbmmn\Framework\Infrastructure\Database\DatabaseInterface;
use Lucasbmmn\Framework\Security\Authentication\ApiKeyValidatorInterface;
use Lucasbmmn\Framework\Security\Authentication\IdentityInterface;
use Override;

final readonly class ApiKeyValidator implements ApiKeyValidatorInterface
{
    public function __construct(
        private DatabaseInterface $db,
    ) {}

    #[Override]
    public function validateApiKey(string $apiKey): ?IdentityInterface
    {
        $client = $this->db->executeQueryOne(
            'SELECT client_id, client_name, scopes FROM api_clients WHERE api_key = :key AND is_active = 1',
            ['key' => hash('sha256', $apiKey)]
        );

        if ($client === []) {
            return null;
        }

        return new ApiClientIdentity(
            id: (string) $client['client_id'],
            name: (string) $client['client_name'],
            roles: explode(',', (string) $client['scopes'])
        );
    }
}
```

### 3. Registering Validators in `container.php`

```php
use App\Security\ApiKeyValidator;
use App\Security\JwtTokenValidator;
use Lucasbmmn\Framework\Security\Authentication\ApiKeyValidatorInterface;
use Lucasbmmn\Framework\Security\Authentication\BearerTokenValidatorInterface;
use function DI\autowire;

return [
    BearerTokenValidatorInterface::class => autowire(JwtTokenValidator::class),
    ApiKeyValidatorInterface::class      => autowire(ApiKeyValidator::class),
];
```

---

## Accessing Authenticated Identity in Controllers

When a request is authenticated, `AuthMiddleware` attaches the `IdentityInterface` to the PSR-7 request under the attribute name `'auth_identity'`. In your controllers, annotate the variable with your concrete `UserIdentity` DTO for full IDE autocomplete and type safety:

```php
namespace App\Controller;

use App\User\Model\UserIdentity;
use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Get;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[Route('/api/me')]
final readonly class ProfileController extends BaseController
{
    #[Get('')]
    public function getProfile(ServerRequestInterface $request): ResponseInterface
    {
        /** @var UserIdentity|null $identity */
        $identity = $request->getAttribute('auth_identity');

        if ($identity === null) {
            return $this->unauthorized(['error' => 'Not authenticated']);
        }

        return $this->ok([
            'id'       => $identity->getIdentifier(),
            'email'    => $identity->email,
            'fullName' => $identity->fullName,
            'roles'    => $identity->getRoles(),
        ]);
    }
}
```

---

## Password Hashing (`PasswordHasherInterface`)

The framework provides a type-safe, extensible password hashing abstraction designed for modern cryptographic standards.

### 1. The `PasswordHasherInterface` Contract

```php
namespace Lucasbmmn\Framework\Security\Password;

use Lucasbmmn\Framework\Security\Password\Exception\InvalidPasswordException;
use Lucasbmmn\Framework\Security\Password\Exception\PasswordHashingException;

interface PasswordHasherInterface
{
    /**
     * Hashes a plain-text password.
     *
     * @param string $plainPassword The plain text password to hash.
     * @return string The hashed password.
     * @throws PasswordHashingException If hashing fails or algorithm is unsupported.
     */
    public function hash(string $plainPassword): string;

    /**
     * Verifies that a plain-text password matches a hashed password (fail-fast).
     *
     * @param string $plainPassword The plain text password.
     * @param string $hashedPassword The hashed password to compare against.
     * @return bool True on successful match.
     * @throws InvalidPasswordException If the password does not match or is invalid.
     */
    public function verify(string $plainPassword, string $hashedPassword): bool;

    /**
     * Checks if the given hash needs to be rehashed based on current algorithm or cost parameters.
     *
     * @param string $hashedPassword The hashed password to inspect.
     * @return bool True if rehashing is needed, false otherwise.
     */
    public function needsRehash(string $hashedPassword): bool;
}
```

---

### 2. Built-in `Argon2idPasswordHasher`

The framework provides an `Argon2idPasswordHasher` implementing `PasswordHasherInterface` powered by PHP's native `PASSWORD_ARGON2ID` algorithm.

#### Configuration via `Argon2idProperties`

Configuration is automatically discovered and hydrated from `config/config.php` under `security.password.argon2id`:

```php
// config/config.php
'security' => [
    'password' => [
        'argon2id' => [
            'memory_cost' => 65536, // 64 MB memory limit in KiB
            'time_cost'   => 4,     // 4 iterations
            'threads'     => 1,     // 1 computing thread
        ],
    ],
],
```

The underlying property class `Lucasbmmn\Framework\Security\Password\Property\Argon2idProperties` uses PHP's native `PASSWORD_ARGON2_DEFAULT_*` constants as defaults:
- `getMemoryCost(): int` (default: `PASSWORD_ARGON2_DEFAULT_MEMORY_COST` = `65536` KiB)
- `getTimeCost(): int` (default: `PASSWORD_ARGON2_DEFAULT_TIME_COST` = `4` iterations)
- `getThreads(): int` (default: `PASSWORD_ARGON2_DEFAULT_THREADS` = `1` thread)

`Argon2idPasswordHasher` relies cleanly on `Argon2idProperties`:

```php
namespace Lucasbmmn\Framework\Security\Password;

use Lucasbmmn\Framework\Security\Password\Property\Argon2idProperties;

final readonly class Argon2idPasswordHasher implements PasswordHasherInterface
{
    public function __construct(
        private Argon2idProperties $properties,
    ) {}
    
    // ...
}
```

---

### 3. Practical Usage Examples

#### Hashing Passwords during User Registration

Inject `PasswordHasherInterface` into your domain services or controller handlers:

```php
namespace App\User\Service;

use App\User\Model\User;
use Lucasbmmn\Framework\Infrastructure\Database\DatabaseInterface;
use Lucasbmmn\Framework\Security\Password\PasswordHasherInterface;

final readonly class UserRegistrationService
{
    public function __construct(
        private DatabaseInterface $db,
        private PasswordHasherInterface $passwordHasher,
    ) {}

    public function register(string $email, string $fullName, string $plainPassword): User
    {
        // 1. Hash password using Argon2id
        $hashedPassword = $this->passwordHasher->hash($plainPassword);

        // 2. Persist user with hashed password
        $this->db->executeNonQuery(
            'INSERT INTO users (email, full_name, password_hash) VALUES (:email, :name, :hash)',
            [
                'email' => $email,
                'name'  => $fullName,
                'hash'  => $hashedPassword,
            ]
        );

        $id = (int) $this->db->executeScalar('SELECT LAST_INSERT_ID()');
        return new User(id: $id, email: $email, fullName: $fullName);
    }
}
```

#### Verifying Passwords & Automatic Rehashing during Login

`verify()` fails fast by throwing `InvalidPasswordException` whenever password credentials do not match. You can also check `needsRehash()` to transparently upgrade legacy hashes (such as older cost factors or Bcrypt hashes) without prompting the user:

```php
namespace App\Security;

use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Infrastructure\Database\DatabaseInterface;
use Lucasbmmn\Framework\Security\Password\Exception\InvalidPasswordException;
use Lucasbmmn\Framework\Security\Password\PasswordHasherInterface;

final readonly class UserAuthenticationService
{
    public function __construct(
        private DatabaseInterface $db,
        private PasswordHasherInterface $passwordHasher,
    ) {}

    public function authenticate(string $email, string $plainPassword): array
    {
        $user = $this->db->executeQueryOne(
            'SELECT id, email, full_name, password_hash, roles FROM users WHERE email = :email LIMIT 1',
            ['email' => $email]
        );

        if (($user)) {
            throw new UnauthorizedException('Invalid email or password.');
        }

        try {
            $this->passwordHasher->verify($plainPassword, (string) $user['password_hash']);
        } catch (InvalidPasswordException) {
            throw new UnauthorizedException('Invalid email or password.');
        }

        // Check if the hash parameters or algorithm have been updated
        if ($this->passwordHasher->needsRehash((string) $user['password_hash'])) {
            $newHash = $this->passwordHasher->hash($plainPassword);
            $this->db->executeQuery(
                'UPDATE users SET password_hash = :hash WHERE id = :id',
                ['hash' => $newHash, 'id' => $user['id']]
            );
        }

        return $user;
    }
}
```

---

### 4. Customizing or Substituting the Password Hasher

`PasswordHasherInterface` is registered by default in `src/Security/container.php` to resolve to `Argon2idPasswordHasher`. If your application needs a different hashing strategy (e.g. Bcrypt or custom Argon2 options), you can override the binding in your application's `container.php`:

```php
use Lucasbmmn\Framework\Security\Password\PasswordHasherInterface;
use App\Security\CustomBcryptPasswordHasher;
use function DI\autowire;

return [
    PasswordHasherInterface::class => autowire(CustomBcryptPasswordHasher::class),
];
```

