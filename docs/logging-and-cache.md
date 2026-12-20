# Logging & Caching

The framework provides structured, production-ready logging with request correlation IDs, sensitive data redaction, and a lightweight PSR-16 file-based caching layer.

---

## 1. Logging Architecture (PSR-3 & Monolog)

The logging system is built on [Monolog](https://github.com/Seldaek/monolog) and wrapped via [`LoggerFactory`](../src/Infrastructure/Logging/LoggerFactory.php).

```mermaid
flowchart TD
    App[Controller / Service / Middleware] -->|PSR-3 LoggerInterface| Logger[Monolog Logger]
    Logger --> ReqProc["RequestIdProcessor (Attaches Request ID)"]
    Logger --> MainStream["Main StreamHandler (app.log)"]
    Logger --> FC[DynamicFingersCrossedHandler]
    FC -->|Normal Requests| Buffer[(In-Memory Buffer)]
    FC -->|Error / Critical Triggered| DumpFile["Dump var/log/errors/Y-m-d-H-i-s_REQUESTID.log"]
```

---

### Logger Configuration

In `config/config.php`:

```php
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
```

---

### Request Correlation IDs (`X-Request-Id`)

Every log entry automatically includes the unique HTTP request ID injected by `RequestIdMiddleware` and processed by `RequestIdProcessor`.

When searching logs, you can trace all actions performed during a specific HTTP request using its `request_id`:

```json
{
  "message": "User login successful",
  "context": {
    "user_id": 42,
    "request_id": "req_65d4a1b8e9f2"
  },
  "level": 200,
  "level_name": "INFO",
  "channel": "app",
  "datetime": "2026-08-19T21:50:00+02:00"
}
```

---

### Dynamic Fingers-Crossed Error Dumps

In production, writing high-volume `debug` and `info` logs to disk can impact I/O performance. The framework includes `DynamicFingersCrossedHandler`:

* It buffers all low-level logs (`debug`, `info`, `notice`) in memory for the duration of the request.
* If no error occurs, the buffer is discarded when the request ends.
* If an `error` or `critical` exception occurs, it automatically dumps the entire in-memory log history of that request into a dedicated file:
  ```
  var/log/errors/2026-08-19-21-50-00_req_65d4a1b8e9f2.log
  ```
  This gives developers the full step-by-step trace leading up to an error without spamming the main log file.

---

### Sensitive Data Redaction & Sanitization

To comply with data privacy regulations (GDPR, PCI-DSS) and avoid leaking credentials into log files, the framework provides automatic out-of-the-box redaction via `RedactionProperties`, `SensitiveDataRedactor` (implementing `SensitiveDataRedactorInterface`), and `SensitiveDataProcessor` for Monolog log record sanitization.

#### Secure Defaults Out-of-the-Box:
* **Headers**: `authorization`, `x-api-key`, `cookie`, `set-cookie`, `x-auth-token`, `proxy-authorization`.
* **Query Parameters**: `token`, `api_key`, `apikey`, `secret`, `password`, `access_token`, `refresh_token`, `client_secret`.
* **Body Keys**: `password`, `password_confirmation`, `secret`, `card_number`, `cvv`, `cvc`, `access_token`, `refresh_token`, `client_secret`, `private_key`, `ssn`, `social_security_number`, `nir`, `iban`, `bic`, `email`, `phone`, `phone_number`.
* **Regex Patterns**:
  * `bearer`: Bearer token masking (`[REDACTED_BEARER]`)
  * `jwt`: JSON Web Token masking (`[REDACTED_JWT]`)
  * `iban`: International Bank Account Number (`[REDACTED_IBAN]`)
  * `french_ssn`: French Social Security Number / NIR (`[REDACTED_FRENCH_SSN]`)
  * `credit_card`: Credit card number blocks (`[REDACTED_CREDIT_CARD]`)
  * `email`: Email address masking (`[REDACTED_EMAIL]`)

You can customize or extend these under `logger.redaction` in `config/config.php`.

---

### Using the Logger in Your Services

Inject `Psr\Log\LoggerInterface` into any service:

```php
namespace App\Service;

use Psr\Log\LoggerInterface;

final readonly class PaymentService
{
    public function __construct(
        private LoggerInterface $logger,
    ) {}

    public function processPayment(int $orderId, float $amount): void
    {
        $this->logger->info("Initiating payment for Order #{$orderId}", ['amount' => $amount]);

        try {
            // Process payment logic...
            $this->logger->debug("Payment gateway responded with 200 OK");
        } catch (\Throwable $e) {
            $this->logger->error("Payment processing failed: {$e->getMessage()}", [
                'order_id' => $orderId,
                'exception' => $e::class,
            ]);
            throw $e;
        }
    }
}
```

---

## 2. Caching (PSR-16 SimpleCache)

The framework includes a file-based PSR-16 cache implementation (`FileCacheAdapter`) decorated with logging capabilities (`LoggingCacheDecorator`).

---

### Cache Configuration

In `config/config.php`:

```php
'cache' => [
    'file' => [
        'directory'        => $env->getPath('CACHE_PATH', 'var/cache/app'),
        'default_lifetime' => $env->getInt('CACHE_DEFAULT_TTL', 3600), // 1 hour in seconds
    ],
],
```

---

### Using the Cache in Services

Inject `Psr\SimpleCache\CacheInterface`:

```php
namespace App\Service;

use Psr\SimpleCache\CacheInterface;

final readonly class CatalogService
{
    public function __construct(
        private CacheInterface $cache,
        private ProductRepository $productRepo,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function getCategories(): array
    {
        $cacheKey = 'catalog_categories_list';

        // Check if data is in cache
        $categories = $this->cache->get($cacheKey);

        if ($categories === null) {
            // Cache miss: fetch from database and store for 2 hours
            $categories = $this->productRepo->findAllCategories();
            $this->cache->set($cacheKey, $categories, ttl: 7200);
        }

        return $categories;
    }

    public function invalidateCategories(): void
    {
        $this->cache->delete('catalog_categories_list');
    }
}
```

---

### Pruning Expired Cache Items

File-based caches can accumulate expired files over time. `FileCacheAdapter` implements `PrunableCacheInterface`:

```bash
# Automatically purges expired cache items from var/cache/app/
php vendor/bin/clear_cache.php --prune

# Or clear all file and data caches
php vendor/bin/clear_cache.php all
```
