# Modular Extensions

The framework provides an explicit, lightweight extension architecture powered by [`ExtensionInterface`](../src/Extension/ExtensionInterface.php) and [`ApplicationBuilder::withExtension()`](../src/Application/ApplicationBuilder.php).

Extensions allow developers to package reusable features—such as alternative cache adapters (Redis, Database), monitoring tools, mailers, or custom middleware bundles—into decoupled, self-contained libraries without polluting the core framework or requiring complex container configuration.

---

## The `ExtensionInterface` Contract

Every extension implements [`Lucasbmmn\Framework\Extension\ExtensionInterface`](../src/Extension/ExtensionInterface.php):

```php
namespace Lucasbmmn\Framework\Extension;

use Lucasbmmn\Framework\Application\ApplicationBuilder;
use NoDiscard;

/**
 * Contract for modular framework extensions that configure the application builder.
 */
interface ExtensionInterface
{
    /**
     * Configures the application builder with the extension's services, middleware, or settings.
     *
     * @param ApplicationBuilder $builder The application builder instance to configure.
     *
     * @return ApplicationBuilder The configured application builder instance.
     */
    #[NoDiscard]
    public function register(ApplicationBuilder $builder): ApplicationBuilder;
}
```

### Why It Returns `ApplicationBuilder`

The [`ApplicationBuilder`](../src/Application/ApplicationBuilder.php) is an **immutable builder** (all configuration methods return modified clones marked with `#[NoDiscard]`). 

By taking and returning `ApplicationBuilder`, extensions fit naturally into this immutable design:

```php
public function register(ApplicationBuilder $builder): ApplicationBuilder
{
    return $builder
        ->withDefinitions([...])
        ->withMiddleware(...);
}
```

---

## Creating an Extension

An extension class typically accepts its configuration via typed constructor parameters and registers its services, middleware, or exception handlers inside `register()`.

### Example: A Database Cache Extension (`DbCacheExtension`)

Here is a complete example of an extension providing an alternative database-backed PSR-16 cache implementation:

```php
<?php

declare(strict_types=1);

namespace MyVendor\FrameworkCacheDb;

use Lucasbmmn\Framework\Application\ApplicationBuilder;
use Lucasbmmn\Framework\Extension\ExtensionInterface;
use Lucasbmmn\Framework\Infrastructure\Database\DatabaseInterface;
use Override;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

use function DI\autowire;

final readonly class DbCacheExtension implements ExtensionInterface
{
    /**
     * @param string $tableName Database table used to store cache items.
     * @param int    $defaultTtl Default time-to-live in seconds.
     */
    public function __construct(
        private string $tableName = 'cache_items',
        private int $defaultTtl = 3600,
    ) {}

    #[Override]
    public function register(ApplicationBuilder $builder): ApplicationBuilder
    {
        return $builder->withDefinitions([
            CacheInterface::class => static function (ContainerInterface $c): CacheInterface {
                /** @var DatabaseInterface $db */
                $db = $c->get(DatabaseInterface::class);

                /** @var LoggerInterface $logger */
                $logger = $c->get(LoggerInterface::class);

                return new DbCacheAdapter(
                    database: $db,
                    table: $this->tableName,
                    defaultTtl: $this->defaultTtl,
                    logger: $logger,
                );
            },
        ]);
    }
}
```

### Example: A Sentry / Error Monitoring Extension (`SentryExtension`)

Extensions are not limited to container definitions. They can also register middleware and configure exception handling:

```php
<?php

declare(strict_types=1);

namespace MyVendor\FrameworkSentry;

use Lucasbmmn\Framework\Application\ApplicationBuilder;
use Lucasbmmn\Framework\Extension\ExtensionInterface;
use Override;

final readonly class SentryExtension implements ExtensionInterface
{
    public function __construct(
        private string $dsn,
        private string $environment = 'production',
    ) {}

    #[Override]
    public function register(ApplicationBuilder $builder): ApplicationBuilder
    {
        // Initialize external client
        \Sentry\init([
            'dsn' => $this->dsn,
            'environment' => $this->environment,
        ]);

        return $builder
            // Add Sentry tracing middleware to the HTTP pipeline
            ->withMiddleware(SentryTracingMiddleware::class)
            // Register container services
            ->withDefinition(SentryClientInterface::class, fn () => new SentryClient($this->dsn));
    }
}
```

---

## Registering Extensions in the Application

In your application's entry point (`public/index.php`), pass extension instances to `ApplicationBuilder::withExtension()`:

```php
<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Application\ApplicationBuilder;
use MyVendor\FrameworkCacheDb\DbCacheExtension;
use MyVendor\FrameworkSentry\SentryExtension;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$app = new ApplicationBuilder()
    ->withExtension(
        new DbCacheExtension(tableName: 'app_cache', defaultTtl: 86400),
        new SentryExtension(dsn: getenv('SENTRY_DSN') ?: '', environment: 'production'),
    )
    ->build();

$app->run(\GuzzleHttp\Psr7\ServerRequest::fromGlobals());
```

You can pass multiple extensions as variadic arguments to a single `withExtension()` call, or chain multiple `->withExtension()` invocations. Extensions are executed sequentially in the order they are provided.

---

## What Extensions Can Configure

Inside `register()`, an extension has access to the full capabilities of [`ApplicationBuilder`](../src/Application/ApplicationBuilder.php):

| Method                                                    | Purpose                                                                                                                              |
|:----------------------------------------------------------|:-------------------------------------------------------------------------------------------------------------------------------------|
| `withDefinition(string $id, mixed $definition)`           | Registers a single service definition into the PHP-DI container.                                                                     |
| `withDefinitions(array $definitions)`                     | Registers multiple service definitions (overriding default framework services).                                                      |
| `withMiddleware(MiddlewareInterface\|string $middleware)` | Appends a PSR-15 middleware to the HTTP pipeline.                                                                                    |
| `withPipeline(callable $customizer)`                      | Completely customizes the middleware pipeline builder.                                                                               |
| `withExceptionHandling(callable $customizer)`             | Registers domain exception mappings on the [`ExceptionHandlerRegistry`](../src/Presentation/Exception/ExceptionHandlerRegistry.php). |
| `withPostResponseTaskProcessor(...)`                      | Replaces or customizes post-response background task processing.                                                                     |
| `withRequestHandler(...)` / `withEmitter(...)`            | Overrides primary kernel request handling or response emission.                                                                      |

---

## Best Practices for Extension Authors

### 1. High Cohesion & Single Responsibility
Keep each extension focused on a single responsibility (e.g. database cache, JWT authenticator, queue worker). Avoid "mega-extensions" that bundle unrelated services.

### 2. Strong Typing in Constructors
Expose explicit, strongly-typed constructor parameters rather than generic associative configuration arrays. This gives developers IDE autocompletion and prevents runtime configuration typos:

```php
// Good: Explicit and type-safe
public function __construct(
    private string $host,
    private int $port = 6379,
    private ?string $password = null,
) {}

// Avoid: Opaque and error-prone
public function __construct(
    private array $options = [],
) {}
```

### 3. Separation of Concerns (Avoid Circular Dependencies)
When writing extensions that interface with low-level kernel infrastructure (like logging or error handling), ensure the extension doesn't create circular DI loops. For example, if building a database logger, use an isolated PDO connection rather than injecting the framework's high-level `DatabaseInterface` (which itself logs via the logger).

### 4. Large Extensions: Delegate to Modular Container Files
If an extension needs to register dozens of services, avoid bloating the `register()` method. Delegate container definitions to a dedicated PHP file:

```php
#[Override]
public function register(ApplicationBuilder $builder): ApplicationBuilder
{
    return $builder
        ->withDefinitions(require __DIR__ . '/container.php')
        ->withMiddleware(MyExtensionMiddleware::class);
}
```
