# Framework

> A lightweight, modern, and high-performance PHP 8.5+ REST API framework inspired by Spring Boot.

[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D%208.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Standards](https://img.shields.io/badge/PSR-3%20%7C%207%20%7C%2011%20%7C%2015%20%7C%2016%20%7C%2017-blue)](https://www.php-fig.org/)

---

## Overview

The **Framework** is a modern PHP 8.5+ framework designed to build structured, fast, type-safe, and maintainable REST APIs and microservices. 

Drawing inspiration from the architectural conventions and ergonomics of **Spring Boot**, the framework combines:
- Strongly-typed `*Properties` configuration binding
- Declarative PHP 8 attributes for routing and validation
- Autowired dependency injection (powered by PHP-DI)
- Clean layered architecture with strict separation of concerns
- Modern PHP 8.5 features (`readonly` classes, clone-with-properties, native attributes)

---

## Key Features

* **Spring Boot Inspired Architecture**: Layered design, strongly-typed configuration classes (`*Properties`), declarative annotations/attributes, and convention over configuration.
* **Modern PHP 8.5+**: Strict typing, `readonly` classes, constructor property promotion, first-class callables, native attributes, and clone-with-properties.
* **Full PSR Standards Compliance**:
  * [PSR-3](https://www.php-fig.org/psr/psr-3/): Monolog logging with dynamic fingers-crossed error dumps and sensitive data redaction.
  * [PSR-7](https://www.php-fig.org/psr/psr-7/): HTTP Message interfaces (`ServerRequestInterface`, `ResponseInterface`).
  * [PSR-11](https://www.php-fig.org/psr/psr-11/): Dependency Injection container (powered by PHP-DI).
  * [PSR-15](https://www.php-fig.org/psr/psr-15/): Middleware pipeline and HTTP server request handlers.
  * [PSR-16](https://www.php-fig.org/psr/psr-16/): SimpleCache caching abstraction with file adapter and pruning support.
  * [PSR-17](https://www.php-fig.org/psr/psr-17/): Standard HTTP factories.
* **Ahead-of-Time (AOT) Production Compilation**:
  * Environment variables compiled to native arrays (`bin/dump_env.php`).
  * Dependency injection container compiled to optimized PHP code.
  * FastRoute routing tables dumped and cached for O(1) route dispatch.
* **Modular DI Discovery**: Modules automatically declare their service definitions in `container.php` files with autowiring and seamless application-level overrides.
* **Attribute Routing**: FastRoute dispatching via expressive attributes (`#[Get]`, `#[Post]`, `#[Put]`, `#[Patch]`, `#[Delete]`, `#[Route]`).
* **Declarative Request Hydration & Validation**: Automatic hydration of request payloads into typed Data Transfer Objects (DTOs) with validation attributes (`#[NotBlank]`, `#[Email]`, `#[Length]`, `#[Pattern]`, etc.).
* **Flexible Security & Authentication**: Pluggable authentication supporting Bearer tokens, API keys, Cookies, composite schemes with strongly-typed `IdentityInterface`, and Argon2id password hashing.
* **Distributed Saga Orchestration**: Built-in Saga orchestrator for executing multistep distributed business transactions with automatic compensating rollbacks upon failure.
* **Post-Response Asynchronous Tasks**: Dispatch background jobs after flushing the HTTP response to the client (`fastcgi_finish_request`).
* **Concurrency Control & Locking**: Mutex locking abstraction (`LockInterface`) with native OS file locking (`FlockLock`) and `synchronize()` closure execution.
* **Modular Extensions**: Decoupled, pluggable architecture via `ExtensionInterface` and immutable `ApplicationBuilder::withExtension()`.

---

## Request Lifecycle

The diagram below illustrates how an incoming HTTP request traverses the framework components:

```mermaid
flowchart TD
    Client([HTTP Client]) -->|HTTP Request| EntryPoint[public/index.php]
    EntryPoint -->|ApplicationBuilder::build| App[Application Kernel]
    App -->|Dispatches Request| Pipeline[PSR-15 Middleware Pipeline]
    
    subgraph Middleware Stack
        Pipeline --> RequestId[1. RequestIdMiddleware]
        RequestId --> ReqLogging[2. RequestLoggingMiddleware]
        ReqLogging --> HttpsRedirect[3. HttpsRedirectMiddleware]
        HttpsRedirect --> Cors[4. CorsMiddleware]
        Cors --> RespHeaders[5. ResponseHeaderMiddleware]
        RespHeaders --> ErrorHandler[6. ErrorHandlerMiddleware]
        ErrorHandler --> PathPrefix[7. PathPrefixMiddleware]
        PathPrefix --> JsonBody[8. JsonBodyParserMiddleware]
        JsonBody --> QueryParser[9. QueryParameterParserMiddleware]
        QueryParser --> Auth[10. AuthMiddleware]
    end

    Auth --> Router[RouterHandler & FastRoute Dispatcher]
    Router --> Controller[Controller Action extends BaseController]
    
    subgraph Controller Execution
        Controller --> Hydrator[RequestHydrator & Validator]
        Controller --> Services[Domain Services / Database / Cache / Saga]
        Controller --> Formatters[ResponseFormatterRegistry JSON / HTML]
    end

    Formatters -->|PSR-7 Response| Pipeline
    Pipeline -->|Final Response| Emitter[EmitterInterface]
    Emitter -->|HTTP Headers & Body| Client
    Emitter -->|Flush Connection| PostProcess[PostResponseTaskProcessorInterface]
    PostProcess -->|Execute Queued Tasks| BackgroundRunner[BackgroundTaskRunner]
```

---

## Quick Start

### 1. Requirements

* **PHP**: `>= 8.5`
* **Extensions**: `ext-json`, `ext-mbstring`, `ext-pdo`
* **Composer**: `2.x`

### 2. Application Entrypoint (`public/index.php`)

```php
<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Application\ApplicationBuilder;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = (new ApplicationBuilder(dirname(__DIR__)))
    // ->withMiddleware(CustomMiddleware::class)
    // ->withDefinition('custom.service', $service)
    ->build();

$app->run(ServerRequest::fromGlobals());
```

### 3. Example Controller

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Get;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Post;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Psr\Http\Message\ResponseInterface;

#[Route('/api/v1')]
final class UserController extends BaseController
{
    #[Get('/users/{id:\d+}')]
    public function show(int $id): ResponseInterface
    {
        return $this->json([
            'id' => $id,
            'name' => 'Alice',
        ]);
    }

    #[Post('/users')]
    public function create(CreateUserDto $dto): ResponseInterface
    {
        // $dto is automatically hydrated and validated from the request body!
        return $this->created(['status' => 'created', 'data' => $dto]);
    }
}
```

---

## Documentation

Comprehensive guides and architectural references are available in the [`docs/`](docs/) directory:

1. [**Getting Started**](docs/getting-started.md) — Setup, application layout, bootstrapping, and your first controller.
2. [**Configuration & Environment**](docs/configuration.md) — `ConfigFactory`, `.env` management, typed `*Properties`, and AOT dump utilities.
3. [**Dependency Injection Container**](docs/dependency-injection.md) — PHP-DI integration, autowiring, container discovery, and service overrides.
4. [**Routing & Controllers**](docs/routing-and-controllers.md) — Route attributes, URL parameter matching, `BaseController` responses, and route caching.
5. [**Middleware Pipeline**](docs/middleware.md) — PSR-15 pipeline architecture, built-in middleware stack, and custom middlewares.
6. [**Request Hydration & Validation**](docs/validation.md) — Type-safe DTO hydration and attribute validation constraints (`#[NotBlank]`, `#[Email]`, etc.).
7. [**Security & Authentication**](docs/security.md) — Multi-strategy auth (Bearer, API Key, Cookies), `IdentityInterface`, password hashing, and CORS.
8. [**Database & Transactions**](docs/database.md) — `DatabaseInterface`, `PdoDatabase`, parameter binding, and transaction closures.
9. [**HTTP Client & Integrations**](docs/http-client.md) — Guzzle PSR-18 wrapper with retry backoff, correlation IDs, and credential redaction.
10. [**Error Handling & Exceptions**](docs/error-handling.md) — Semantic HTTP exception hierarchy, content negotiation, and debug masking.
11. [**Logging & Caching**](docs/logging-and-cache.md) — Monolog, dynamic FingersCrossed buffers, PSR-16 `FileCacheAdapter`, and cache pruning.
12. [**Advanced Features**](docs/advanced-features.md) — Distributed Saga orchestrator, post-response tasks, Smarty view rendering, and file locking.
13. [**Modular Extensions**](docs/extensions.md) — Pluggable framework extensions with `ExtensionInterface` and `ApplicationBuilder`.
14. [**Production Readiness & Compilation**](docs/production.md) — The 3 pillars of production AOT compilation and deployment guide.
15. [**Architecture & Design Principles**](docs/architecture.md) — Spring Boot inspired 4-tier architecture and domain immutability.
16. [**Security Hardening Best Practices**](docs/security-best-practices.md) — Argon2id hashing, log redaction, RBAC, and race condition prevention.
17. [**REST API Best Practices**](docs/best-practices.md) — Thin controllers, status codes, and `PagedResult` envelopes.

---

## Development & Quality Tools

```bash
# Run the test suite (PHPUnit)
composer test

# Run static analysis (PHPStan Level Strict)
composer phpstan

# Check coding standards (PHP-CS-Fixer)
composer cs-check

# Run full quality check (CS-Fixer + PHPStan)
composer quality
```

---

## Author

Created by Lucasbmmn.

---

## License

This project is licensed under the [MIT License](LICENSE).
