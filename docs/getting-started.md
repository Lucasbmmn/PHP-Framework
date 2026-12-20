# Getting Started

This guide walks you through setting up a new application using the **Framework**.

---

## Requirements

* **PHP**: `>= 8.5`
* **PHP Extensions**:
  * `ext-json`
  * `ext-mbstring`
  * `ext-pdo` (and `pdo_mysql` for MySQL database support)
* **Package Manager**: [Composer 2+](https://getcomposer.org/)

---

## Recommended Application Directory Layout

A standard application built with the framework typically uses the following directory structure:

```
my-api-project/
├── config/
│   └── config.php               # Main application configuration
├── public/
│   ├── .htaccess                # Apache URL rewriting (or Nginx equivalent)
│   └── index.php                # Application HTTP entrypoint
├── src/
│   ├── Controller/
│   │   └── PingController.php   # API Controllers
│   ├── Dto/                     # Request / Response Data Transfer Objects
│   ├── Service/                 # Domain Services & Business Logic
│   └── container.php            # Optional module-level DI definitions
├── templates/                   # Smarty / HTML templates (if rendering views)
├── var/
│   ├── cache/                   # Compiled container, env, and Smarty cache
│   └── log/                     # Application & error log files
├── .env                         # Local environment variables
├── .env.example                 # Example environment template
└── composer.json
```

---

## Application Entrypoint (`public/index.php`)

The framework provides [`ApplicationBuilder`](../src/Application/ApplicationBuilder.php) (implementing [`ApplicationBuilderInterface`](../src/Application/ApplicationBuilderInterface.php)) to bootstrap and run the application lifecycle. It configures the dependency injection container, wires the PSR-15 middleware pipeline, and manages the HTTP request-response flow.

Create `public/index.php`:

```php
<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Application\ApplicationBuilder;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new ApplicationBuilder(dirname(__DIR__))
    // ->withMiddleware(CustomMiddleware::class)       // Optional: append custom middleware
    // ->withDefinition('custom.service', $service)    // Optional: override DI definition
    // ->withDefinitions(['config.key' => 'val'])      // Optional: batch DI overrides
    ->build();

$app->run(ServerRequest::fromGlobals());
```

### `ApplicationBuilder` Capabilities

The `ApplicationBuilder` supports comprehensive customization before building:

| Method                                                                    | Description                                                     |
|:--------------------------------------------------------------------------|:----------------------------------------------------------------|
| `withBaseDir(string $baseDir)`                                            | Sets the root project directory (defaults to parent of `src/`). |
| `withExtension(ExtensionInterface ...$extensions)`                        | Registers modular extensions ([see Extensions](extensions.md)). |
| `withMiddleware(string\|MiddlewareInterface $middleware)`                 | Appends middleware to the execution pipeline.                   |
| `withPipeline(callable $customizer)`                                      | Customizes the middleware pipeline builder.                     |
| `withExceptionHandling(callable $customizer)`                             | Customizes the domain exception handling registry.              |
| `withDefinition(string $id, mixed $definition)`                           | Adds or overrides a single DI container definition.             |
| `withDefinitions(array $definitions)`                                     | Merges an associative array of DI definitions.                  |
| `withContainer(ContainerInterface $container)`                            | Supplies a pre-built PSR-11 container directly.                 |
| `withContainerFactory(ContainerFactoryInterface $factory)`                | Customizes container factory behavior.                          |
| `withRequestHandler(RequestHandlerInterface $handler)`                    | Overrides the primary HTTP request handler.                     |
| `withEmitter(EmitterInterface $emitter)`                                  | Overrides the HTTP response emitter.                            |
| `withPostResponseTaskProcessor(PostResponseTaskProcessorInterface $proc)` | Overrides the post-response background task processor.          |
| `build(): ApplicationInterface`                                           | Builds the configured `Application` instance.                   |

---

### Under the Hood: Low-Level Pipeline Lifecycle

If you prefer full manual control over every step of the request lifecycle, you can wire each component explicitly without `ApplicationBuilder`:

```php
<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessorInterface;
use Lucasbmmn\Framework\Infrastructure\Config\ConfigFactory;
use Lucasbmmn\Framework\Infrastructure\Container\ContainerFactory;
use Lucasbmmn\Framework\Presentation\Emitter\EmitterInterface;
use Lucasbmmn\Framework\Property\ConfigPathResolver;
use Lucasbmmn\Framework\Property\PropertyHydrator;
use Lucasbmmn\Framework\Property\PropertyScanner;
use Lucasbmmn\Framework\Property\PropertyValueCaster;
use Psr\Http\Server\RequestHandlerInterface;

require dirname(__DIR__) . '/vendor/autoload.php';

$baseDir = dirname(__DIR__);

// 1. Initialize Configuration (loads .env or cached env.php)
$configFactory = new ConfigFactory($baseDir);

// 2. Build Dependency Injection Container (with autowiring, property binding, and discovery)
$propertyScanner = new PropertyScanner();
$propertyHydrator = new PropertyHydrator(
    new ConfigPathResolver(),
    new PropertyValueCaster(),
);
$containerFactory = new ContainerFactory($baseDir, $configFactory, $propertyScanner, $propertyHydrator);
$container = $containerFactory->create();

// 3. Create PSR-7 ServerRequest from PHP superglobals
$request = ServerRequest::fromGlobals();

// 4. Process Request through the PSR-15 Middleware Pipeline
/** @var RequestHandlerInterface $requestHandler */
$requestHandler = $container->get(RequestHandlerInterface::class);
$response = $requestHandler->handle($request);

// 5. Emit HTTP Response to Client (Headers & Body, flushes connection)
/** @var EmitterInterface $emitter */
$emitter = $container->get(EmitterInterface::class);
$emitter->emit($response);

// 6. Execute Asynchronous Background Tasks (post-response)
/** @var PostResponseTaskProcessorInterface $postProcessor */
$postProcessor = $container->get(PostResponseTaskProcessorInterface::class);
$postProcessor->process();
```

---

## Web Server URL Rewriting

To route all requests through `public/index.php`:

### Apache (`public/.htaccess`)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```

### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

---

## Creating Your First Controller

Controllers extend `BaseController` and use routing attributes:

Create `src/Controller/PingController.php`:

```php
<?php

namespace App\Controller;

use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Get;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[Route('/api')]
final readonly class PingController extends BaseController
{
    #[Get('/ping')]
    public function ping(ServerRequestInterface $request): ResponseInterface
    {
        return $this->ok([
            'status' => 'healthy',
            'timestamp' => time(),
        ]);
    }
}
```

---

## Running the Development Server

You can run your application locally using PHP's built-in web server:

```bash
php -S localhost:8000 -t public
```

Send a test request:

```bash
curl http://localhost:8000/api/ping
```

Expected output:
```json
{
  "status": "healthy",
  "timestamp": 1771527600
}
```

---

## Next Steps

* [Read the Configuration Guide](configuration.md) to set up environments and options.
* [Learn about Dependency Injection](dependency-injection.md) to register and auto-discover your services.
* [Explore Routing & Controllers](routing-and-controllers.md) for full HTTP method and response helpers.
