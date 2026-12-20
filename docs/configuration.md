# Configuration & Environment

The framework provides a robust, type-safe configuration system based on environment variables, `.env` file parsing, and ahead-of-time compiled cache files for maximum production performance.

---

## Configuration Architecture

1. **`ConfigFactory`**: Initializes the environment (from `var/cache/env.php` or `.env`) and executes `config/config.php`.
2. **`Env` (`EnvInterface`)**: Injected into `config/config.php` to provide strongly-typed getters with fallback defaults.
3. **`config/config.php`**: A PHP file returning an associative configuration array or a callable `fn(EnvInterface $env): array`.

```mermaid
flowchart LR
    DotEnv[".env File"] -->|Local Dev| ConfigFactory
    CacheEnv["var/cache/env.php"] -->|Production Cached| ConfigFactory
    ConfigFactory -->|Instantiates| Env["Env (EnvInterface)"]
    Env -->|Injected into| ConfigFile["config/config.php"]
    ConfigFile -->|Returns| ConfigArray["$config Array (bound as 'config' in Container)"]
```

---

## Reading Environment Variables with `EnvInterface`

The `EnvInterface` instance injected into `config/config.php` provides type-casting methods with default fallback values:

```php
use Lucasbmmn\Framework\Infrastructure\Config\EnvInterface;

return function (EnvInterface $env): array {
    return [
        'app' => [
            'name'       => $env->getString('APP_NAME', 'My API'),
            'env'        => $env->getString('APP_ENV', 'development'),
            'debug'      => $env->getBool('APP_DEBUG', true),
            'port'       => $env->getInt('APP_PORT', 8080),
            'rate_limit' => $env->getFloat('RATE_LIMIT', 10.5),
            'log_path'   => $env->getPath('LOG_PATH', 'var/log/app.log'), // Resolves relative paths to project root
        ],
    ];
};
```

### Available `EnvInterface` Methods

| Method                                          | Return Type | Description                                                                                                               |
|-------------------------------------------------|-------------|---------------------------------------------------------------------------------------------------------------------------|
| `get(string $key)`                              | `mixed`     | Returns the raw value from environment or `null` if not set.                                                              |
| `getString(string $key, ?string $default = '')` | `?string`   | Returns the value as a string (or `$default` if not set).                                                                 |
| `getBool(string $key, ?bool $default = false)`  | `?bool`     | Converts `1`, `'true'`, `'yes'`, `'on'` to `true` (via `FILTER_VALIDATE_BOOLEAN`).                                        |
| `getInt(string $key, ?int $default = 0)`        | `?int`      | Casts value to integer (or `$default` if missing/empty).                                                                  |
| `getFloat(string $key, ?float $default = 0.0)`  | `?float`    | Casts value to float (or `$default` if missing/empty).                                                                    |
| `getPath(string $key, ?string $default = '')`   | `?string`   | Returns an absolute path. If the value is a relative path, it is automatically prepended with the project root directory. |

---

## Full `config/config.php` Example

Below is a complete reference of the standard framework configuration options:

```php
<?php

use Lucasbmmn\Framework\Infrastructure\Config\EnvInterface;

return function (EnvInterface $env): array {
    $baseDir = dirname(__DIR__);
    $isProd = $env->getString('APP_ENV') === 'production';

    return [
        'app' => [
            'name'            => $env->getString('APP_NAME', 'Framework App'),
            'env'             => $env->getString('APP_ENV', 'development'),
            'debug'           => $env->getBool('APP_DEBUG', !$isProd),
            'cache_dir'       => $env->getPath('APP_CACHE_DIR', 'var/cache'),
            'src_dir'         => $baseDir . '/src',
        ],

        'routing' => [
            'path_prefix' => $env->getString('ROUTING_PATH_PREFIX', ''), // e.g. '/api/v1'
        ],

        'clock' => [
            'timezone' => $env->getString('APP_TIMEZONE', 'UTC'),
        ],

        'security' => [
            'cors' => [
                'allow_origin'  => $env->getString('CORS_ALLOW_ORIGIN', '*'),
                'allow_methods' => $env->getString('CORS_ALLOW_METHODS', 'GET, POST, PUT, DELETE, PATCH, OPTIONS'),
                'allow_headers' => $env->getString('CORS_ALLOW_HEADERS', 'Content-Type, Authorization, X-API-Key, X-Request-Id'),
            ],
            'password' => [
                'argon2id' => [
                    'memory_cost' => $env->getInt('SECURITY_ARGON2ID_MEMORY_COST', 65536), // 64 MB (KiB)
                    'time_cost'   => $env->getInt('SECURITY_ARGON2ID_TIME_COST', 4),       // 4 iterations
                    'threads'     => $env->getInt('SECURITY_ARGON2ID_THREADS', 1),         // 1 thread
                ],
            ],
            'auth' => [
                'default_required' => $env->getBool('AUTH_DEFAULT_REQUIRED', true),
                'whitelist'        => [
                    '/api/ping',
                    '/api/health',
                    '/api/auth/login',
                ],
                'blacklist'    => [],
                'redirect_url' => '/api/auth/login',
                'api_key' => [
                    'header_name' => 'X-API-Key',
                ],
                'cookie' => [
                    'name' => 'access_token',
                ],
            ],
        ],

        'database' => [
            'mysql' => [
                'host'     => $env->getString('DB_HOST', '127.0.0.1'),
                'port'     => $env->getString('DB_PORT', '3306'),
                'database' => $env->getString('DB_NAME', 'app_db'),
                'username' => $env->getString('DB_USER', 'root'),
                'password' => $env->getString('DB_PASSWORD', ''),
            ],
        ],

        'http' => [
            'timeout'        => $env->getInt('HTTP_TIMEOUT', 10),
            'enable_retry'   => $env->getBool('HTTP_ENABLE_RETRY', true),
            'max_retries'    => $env->getInt('HTTP_MAX_RETRIES', 3),
            'retry_delay_ms' => $env->getInt('HTTP_RETRY_DELAY_MS', 1000),
        ],

        'logger' => [
            'name'            => $env->getString('LOG_NAME', 'app'),
            'path'            => $env->getPath('LOG_PATH', 'var/log/app.log'),
            'level'           => $env->getString('LOG_LEVEL', 'debug'), // debug, info, notice, warning, error, critical
            'format'          => $env->getString('LOG_FORMAT', 'json'),  // 'json' or 'text'
            'fingers_crossed' => [
                'enabled'      => $env->getBool('LOG_FINGERS_CROSSED_ENABLED', true),
                'action_level' => 'error', // buffers lower logs and dumps on error/critical
                'dir'          => $env->getPath('LOG_FC_DIR', 'var/log/errors'),
            ],
            'redaction' => [
                'headers'        => ['authorization', 'x-api-key', 'cookie'],
                'query_params'   => ['token', 'api_key', 'secret'],
                'body_keys'      => ['password', 'card_number', 'cvv', 'access_token'],
                'regex_patterns' => [
                    'bearer' => '/bearer\s+[a-z0-9._-]+/i',
                ],
            ],
        ],

        'cache' => [
            'file' => [
                'directory'        => $env->getPath('CACHE_PATH', 'var/cache/app'),
                'default_lifetime' => $env->getInt('CACHE_DEFAULT_TTL', 3600),
                'namespace'        => '',
            ],
        ],

        'lock' => [
            'flock' => [
                'directory'    => $env->getPath('LOCK_PATH', 'var/lock'),
                'auto_release' => $env->getBool('LOCK_AUTO_RELEASE', true),
            ],
        ],

        'view' => [
            'smarty' => [
                'template_dir'      => $env->getPath('templates'),
                'compile_dir'       => $env->getPath('var/cache/smarty'),
                'default_extension' => '.tpl',
            ],
            'error_templates' => [
                404 => 'errors/404.tpl',
                500 => 'errors/500.tpl',
            ],
        ],
    ];
};
```

---

## Attribute-Based Property Classes (`#[Property]`)

Instead of manually writing factory closures in `container.php` to extract nested keys from `$config`, you can decorate strongly-typed Property classes with the `#[Property]` attribute (`Lucasbmmn\Framework\Property\Attribute\Property`).

The framework automatically:
1. **Discovers** all classes annotated with `#[Property]` across framework and application `src/` directories.
2. **Registers** them into the DI container.
3. **Hydrates and injects** configuration values into their constructor parameters.

### Example: Declarative Property Class

```php
namespace App\Payment\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

#[Property('services.stripe')]
final readonly class StripeProperties
{
    public function __construct(
        #[Property('secret-key')]
        private string $secretKey,

        #[Property('webhook.signing-secret')]
        private string $webhookSecret,

        private int $timeout = 30,
        private ?string $apiVersion = null,
    ) {}

    public function getSecretKey(): string
    {
        return $this->secretKey;
    }

    public function getWebhookSecret(): string
    {
        return $this->webhookSecret;
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }

    public function getApiVersion(): ?string
    {
        return $this->apiVersion;
    }
}
```

### Configuration Matching Rules

1. **Class-Level Prefix (`#[Property('prefix')]`)**:
   - Specifies the base configuration path (e.g. `'database'`, `'security.cors'`, or `'services.stripe'`).
   - If omitted or empty (`#[Property]`), parameter paths are evaluated from the root of the configuration array.
2. **Parameter-Level Path (`#[Property('path')]`)**:
   - Specifies the relative path from the class prefix.
   - Dot notation (`.`) navigates nested arrays (e.g. `'webhook.signing-secret'` maps to `$config['services']['stripe']['webhook']['signing-secret']`).
   - Keys are matched with **exact case sensitivity**.
3. **Unannotated Parameters**:
   - If a constructor parameter does not have an explicit `#[Property]` attribute, its name is automatically converted to **`snake_case`** (e.g. `$apiVersion` looks for `api_version`, `$cacheDir` looks for `cache_dir`, `$timeout` looks for `timeout`).

### Supported Parameter Types & Type Casting

The hydrator automatically handles type coercion based on constructor type-hints:

| Type                              | Coercion / Handling                                                                                                                |
|-----------------------------------|------------------------------------------------------------------------------------------------------------------------------------|
| `string`                          | Casts to string `(string) $value`                                                                                                  |
| `int`                             | Casts to integer `(int) $value`                                                                                                    |
| `float`                           | Casts to float `(float) $value`                                                                                                    |
| `bool`                            | Evaluated via `filter_var($value, FILTER_VALIDATE_BOOLEAN)` (handles `true`, `false`, `1`, `0`, `'true'`, `'false'`, `'1'`, `'0'`) |
| `array`                           | Casts to array `(array) $value`                                                                                                    |
| `BackedEnum`                      | Instantiated via `$enumClass::tryFrom($value)` or `$enumClass::from($value)`                                                       |
| Enums with static factory methods | Calls static factory method (e.g. `EnvironmentEnum::fromString($value)`)                                                           |
| `Monolog\Level`                   | Instantiated via `Level::fromName(strtoupper($value))`                                                                             |
| Nested Property Class             | Recursively hydrated from the nested configuration array                                                                           |
| Nullable (`?Type`)                | If the configuration key is missing, `null` is passed                                                                              |
| Default Values (`= value`)        | If the configuration key is missing, the parameter default value is used                                                           |

> [!NOTE]
> If a required configuration parameter (non-nullable and without a default value) is missing in the configuration array, a `PropertyBindingException` is thrown.

### Dependency Injection & Service Autowiring

Classes annotated with `#[Property]` are auto-registered in the DI container. You do not need to register them in a `container.php` file:

```php
namespace App\Payment\Service;

use App\Payment\Property\StripeProperties;

final readonly class StripeClient
{
    public function __construct(
        private StripeProperties $properties, // Injected automatically by the DI container
    ) {}

    public function charge(float $amount): void
    {
        $apiKey = $this->properties->getSecretKey();
        $timeout = $this->properties->getTimeout();
        // Execute charge...
    }
}
```

If you ever need custom instantiation logic, you can still define an explicit factory for the property class in your module's `container.php`, which will take precedence over auto-discovery.

---

### Property Discovery Cache

When running in production (`app.env=production`) with `app.cache_dir` configured, the framework caches the merged list of framework and application `#[Property]` classes in:

`var/cache/property_classes.php`

This avoids rescanning source directories and executing reflection during container creation on every request.

* **Development vs. Production**: In development (`app.env=development`), property classes are scanned dynamically so changes take effect immediately without clearing the cache.
* **Cache Management**: Clear or warm the cache whenever you add, remove, or rename a `#[Property]` class in production:
```bash
php vendor/bin/clear_cache.php container
```

---

## Environment Caching & Custom Cache Directories

In production, parsing `.env` on every request introduces file I/O overhead. The framework provides `dump_env.php` (exposed in `vendor/bin/dump_env.php`) to compile `.env` into a standalone PHP array file (`env.php`):

```bash
php vendor/bin/dump_env.php
```

When `env.php` exists in the cache folder, `ConfigFactory` directly reads `env.php` and completely skips calling `vlucas/phpdotenv`.

> [!IMPORTANT]
> **Custom Cache Directory Discovery (`APP_CACHE_DIR`)**:
> `ConfigFactory` looks for `env.php` inside the cache directory. By default, it checks `'var/cache'`.
>
> If your application uses a custom cache folder other than `'var/cache'`, the framework cannot read `env.php` to know where the cache folder is located. Therefore, you must either:
> 1. Set the `APP_CACHE_DIR` environment variable on the server (e.g. in your web server virtual host configuration, Docker environment, or system `$_SERVER['APP_CACHE_DIR']` / `getenv('APP_CACHE_DIR')`).
> 2. Pass the explicit path directly to `ConfigFactory` when instantiating it in `public/index.php`:
>    ```php
>    $configFactory = new ConfigFactory(
>        baseDir: $baseDir,
>        cacheDir: '/custom/cache/path'
>    );
>    ```

---

## Cache Maintenance (`clear_cache.php`)

The framework ships with `clear_cache.php` (exposed in `vendor/bin/clear_cache.php`). It provides granular control over clearing file caches, application data caches, or pruning expired cache entries.

### CLI Usage

```bash
php vendor/bin/clear_cache.php [options] [targets]
```

### Targets

| Target      | Description                                                                                                         |
|-------------|---------------------------------------------------------------------------------------------------------------------|
| *(none)*    | Clears all standard file caches (`env.php`, `routes.cache.php`, `CompiledContainer.php`, and residual cache files). |
| `all`       | Clears all file caches **and** the application data cache (`Psr\SimpleCache\CacheInterface`).                       |
| `env`       | Clears only the compiled environment cache (`var/cache/env.php`).                                                   |
| `routes`    | Clears FastRoute compiled routes (`var/cache/routes.cache.php`).                                                    |
| `container` | Clears compiled DI Container cache (`var/cache/CompiledContainer.php`).                                             |
| `files`     | Clears all filesystem cache files in `var/cache/*`.                                                                 |
| `app`       | Clears application data cache (`CacheInterface::clear()`).                                                          |

### Options

| Option               | Description                                                                              |
|----------------------|------------------------------------------------------------------------------------------|
| `--dry-run`, `--dry` | Simulates the operation without modifying files or storage.                              |
| `--prune`            | Calls `PrunableCacheInterface::prune()` to delete only expired cache items from storage. |
| `-h`, `--help`       | Displays the help message with examples.                                                 |

### Examples

```bash
# Clear standard file caches
php vendor/bin/clear_cache.php

# Prune expired items from application storage
php vendor/bin/clear_cache.php --prune

# Clear only the compiled container
php vendor/bin/clear_cache.php container

# Clear everything (files + application data cache) and prune storage
php vendor/bin/clear_cache.php all --prune

# Preview what would be deleted without modifying files
php vendor/bin/clear_cache.php --dry-run
```

---

## Recommended `composer.json` Scripts

In your application's `composer.json`, you can define shortcuts to run these tools:

```json
{
    "scripts": {
        "env:dump": "vendor/bin/dump_env.php",
        "cache:clear": "vendor/bin/clear_cache.php",
        "cache:prune": "vendor/bin/clear_cache.php --prune"
    }
}
```
