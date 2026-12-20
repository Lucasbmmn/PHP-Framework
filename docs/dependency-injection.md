# Dependency Injection Container

The framework uses [PHP-DI](https://php-di.org/) to provide a powerful, PSR-11 compliant Dependency Injection (DI) container with autowiring, ahead-of-time compilation, and automated multi-module definition discovery.

---

## Container Architecture

```mermaid
flowchart TD
    Config[ConfigFactory] -->|Provides 'config' Array| ContainerFactory[ContainerFactory]
    ContainerFactory --> ScanFW[1. Scan Framework<br>src/**/container.php]
    ContainerFactory --> ScanApp[2. Scan Application<br>src/**/container.php]
    ScanFW --> Merge[Merge DI Definitions]
    ScanApp -->|Overrides Framework Keys| Merge
    Merge --> Builder[DI\ContainerBuilder]
    Builder -->|Dev Mode| Container[(DI\Container)]
    Builder -->|Prod Mode| Compile[Compile to<br>var/cache/CompiledContainer.php] --> Container
```

---

## Bootstrapping the Container

The container is initialized by [`ContainerFactory`](../src/Infrastructure/Container/ContainerFactory.php) using [`ConfigFactory`](../src/Infrastructure/Config/ConfigFactory.php), [`PropertyScanner`](../src/Property/PropertyScanner.php), and [`PropertyHydrator`](../src/Property/PropertyHydrator.php):

```php
use Lucasbmmn\Framework\Infrastructure\Config\ConfigFactory;
use Lucasbmmn\Framework\Infrastructure\Container\ContainerFactory;
use Lucasbmmn\Framework\Property\ConfigPathResolver;
use Lucasbmmn\Framework\Property\PropertyHydrator;
use Lucasbmmn\Framework\Property\PropertyScanner;
use Lucasbmmn\Framework\Property\PropertyValueCaster;

$configFactory = new ConfigFactory($baseDir);
$propertyScanner = new PropertyScanner();
$propertyHydrator = new PropertyHydrator(
    new ConfigPathResolver(),
    new PropertyValueCaster(),
);

$containerFactory = new ContainerFactory($baseDir, $configFactory, $propertyScanner, $propertyHydrator);

// Returns a configured Psr\Container\ContainerInterface (DI\Container instance)
$container = $containerFactory->create();
```

---

## Autowiring & Production Compilation

* **Autowiring Enabled**: All classes with type-hinted constructor parameters are automatically resolved and instantiated without manual configuration as long as their dependencies are known or autowirable.
* **Ahead-of-Time Compilation**: When `app.env` is set to `production` (or `prod`), [`ContainerFactory`](../src/Infrastructure/Container/ContainerFactory.php) automatically compiles the container definition tree into optimized PHP files inside `app.cache_dir`.

---

## Modular Auto-Discovery & Overrides

The framework eliminates centralized service registries. Any module or subdirectory in `src/` can expose its own definitions by placing a `container.php` file in that directory.

### Discovery & Override Behavior
1. **Framework-level definitions**: Scans `Lucasbmmn\Framework` directories (`src/Async/container.php`, `src/Infrastructure/*/container.php`, `src/Presentation/container.php`, `src/Security/container.php`, `src/Saga/container.php`, `src/Validation/container.php`, etc.).
2. **Application-level definitions**: Scans your application's `src/**/container.php` files and merges them. You can override any built-in framework service (such as [`AuthenticatorInterface`](../src/Security/Authentication/AuthenticatorInterface.php), [`EmitterInterface`](../src/Presentation/Emitter/EmitterInterface.php), or [`RouteLoaderInterface`](../src/Presentation/Routing/RouteLoaderInterface.php)) simply by redefining that key in your application's `container.php`.

---

## Writing a Module `container.php`

A `container.php` file must return an associative array mapping service names or interface class-strings to their implementations or factory callables.

### Example: Application Module Definitions (`src/User/container.php`)

```php
<?php

use App\User\Repository\UserRepository;
use App\User\Repository\UserRepositoryInterface;
use App\User\Service\UserService;
use App\User\Service\UserServiceInterface;
use function DI\autowire;

return [
    // 1. Binding Interface to Implementation via autowire()
    UserRepositoryInterface::class => autowire(UserRepository::class),

    // 2. Binding Interface to Service
    UserServiceInterface::class => autowire(UserService::class),
];
```

---

## The Property Class Pattern

For maintainable architecture, avoid injecting raw, untyped `$config` arrays directly into domain services. Instead, encapsulate configuration in dedicated, strongly-typed `*Properties` classes.

### Step 1: Create an Attribute-Decorated Properties Class

Decorate your strongly-typed properties class with `#[Property]`:

```php
namespace App\Payment\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

#[Property('services.stripe')]
final readonly class StripeProperties
{
    public function __construct(
        private string $secretKey,      // mapped from $config['services']['stripe']['secret_key']
        private string $webhookSecret,  // mapped from $config['services']['stripe']['webhook_secret']
        private int $timeout = 30,      // mapped from $config['services']['stripe']['timeout'], fallback to 30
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
}
```

### Step 2: Automatic Container Registration

**No manual `container.php` binding is needed!**
The framework automatically discovers all `#[Property]` classes, resolves their configuration values, and registers them into the DI container.

In production mode, the discovered class list is cached to `{app.cache_dir}/property_classes.php` to optimize bootstrap performance. Clear the cache after adding, removing, or renaming property classes.

> [!TIP]
> If you need custom instantiation logic or manual factory behavior, you can still define an explicit factory for `StripeProperties::class` in your module's `container.php`. Explicit module definitions will automatically override auto-discovery.

### Step 3: Inject Properties into Your Service

```php
namespace App\Payment\Service;

use App\Payment\Property\StripeProperties;

final readonly class StripeClient
{
    public function __construct(
        private StripeProperties $properties,
    ) {}

    public function charge(float $amount): void
    {
        $apiKey = $this->properties->getSecretKey();
        $timeout = $this->properties->getTimeout();
        // Execute charge...
    }
}
```

---

## Injecting Services into Controllers

Controllers extend `BaseController` and receive autowired dependencies via their constructor:

```php
namespace App\Controller;

use App\User\Service\UserServiceInterface;
use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Get;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterInterface;
use Lucasbmmn\Framework\Validation\RequestHydratorInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[Route('/api/users')]
final readonly class UserController extends BaseController
{
    public function __construct(
        ResponseFactoryInterface $responseFactory,
        RequestHydratorInterface $requestHydrator,
        ResponseFormatterInterface $responseFormatter,
        private UserServiceInterface $userService, // Autowired automatically
    ) {
        parent::__construct($responseFactory, $requestHydrator, $responseFormatter);
    }

    #[Get('')]
    public function list(ServerRequestInterface $request): ResponseInterface
    {
        $users = $this->userService->getAllUsers();
        return $this->ok($users);
    }
}
```

---

## Modular Extensions

To package reusable DI definitions, services, and middleware into decoupled third-party libraries, use the framework's [Extensions](extensions.md) architecture via [`ExtensionInterface`](../src/Extension/ExtensionInterface.php).
