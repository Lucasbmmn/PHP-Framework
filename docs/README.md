# Framework Documentation

> A lightweight, modern, and high-performance PHP 8.5+ REST API framework inspired by Spring Boot.

---

## Overview

The **Framework** is designed to build structured, fast, and maintainable REST APIs and web services in modern PHP 8.5+. Inspired by the architectural conventions and developer ergonomics of **Spring Boot** (strongly-typed property classes, declarative attributes/annotations, autowired dependency injection, and clean layered design).
The framework adheres strictly to PHP Standards Recommendations (PSRs), provides automatic dependency injection discovery, clean attribute-based routing, type-safe request validation, multi-strategy authentication, distributed Saga transactions, and post-response asynchronous task processing.

### Key Features & Design Principles

* **Spring Boot Inspired Architecture**: Layered design, strongly-typed `*Properties` configuration binding, declarative attributes, and convention over configuration.
* **Modern PHP 8.5+**: Strict typing, `readonly` classes, constructor property promotion, first-class callables, and native PHP 8 attributes.
* **PSR Standards Compliance**:
  * [PSR-3](https://www.php-fig.org/psr/psr-3/): Logging abstraction with Monolog and dynamic fingers-crossed error dumps.
  * [PSR-7](https://www.php-fig.org/psr/psr-7/): HTTP Message interfaces (`ServerRequestInterface`, `ResponseInterface`, `StreamInterface`).
  * [PSR-11](https://www.php-fig.org/psr/psr-11/): Dependency Injection container (powered by PHP-DI).
  * [PSR-15](https://www.php-fig.org/psr/psr-15/): HTTP Server Request Handlers and Middleware pipeline.
  * [PSR-16](https://www.php-fig.org/psr/psr-16/): SimpleCache caching abstraction.
  * [PSR-17](https://www.php-fig.org/psr/psr-17/): HTTP Factories.
* **Ahead-of-Time Production Compilation**: 3-pillar production compilation for environment variables (`env.php`), DI container definitions (`CompiledContainer.php`), and FastRoute routing tables (`routes.cache.php`).
* **Modular DI Discovery**: Modules automatically declare their service definitions in `container.php` files with autowiring and seamless application-level overrides.
* **Fast Attribute Routing**: Intuitive routing powered by FastRoute and PHP attributes (`#[Get]`, `#[Post]`, `#[Put]`, `#[Patch]`, `#[Delete]`, `#[Route]`).
* **Declarative Request Validation**: Automatic request hydration into Data Transfer Objects (DTOs) with property constraint attributes (`#[Email]`, `#[Length]`, `#[NotNull]`, `#[NotBlank]`, etc.).
* **Flexible Security**: Pluggable authentication supporting Bearer tokens, API keys, Cookies, composite schemes with strongly-typed `IdentityInterface` DTOs, and native password hashing (`PasswordHasherInterface` / `Argon2idPasswordHasher`).
* **HTTP Client Abstraction**: Guzzle PSR-18 wrapper with request profiling, auto-retry, logging, and sensitive data redaction.
* **Saga Orchestration**: Built-in Saga orchestrator for executing multistep business transactions with automatic compensating rollbacks.
* **Post-Response Asynchronous Tasks**: Dispatch background jobs after flushing the HTTP response to the client (`fastcgi_finish_request`).
* **Concurrency Control & Resource Locking**: Mutex locking abstraction (`LockInterface`) with native OS file locking (`FlockLock`) and `synchronize()` closure execution to prevent race conditions.

---

## Request Lifecycle

The diagram below illustrates how an incoming HTTP request traverses the framework components:

```mermaid
flowchart TD
    Client([HTTP Client]) -->|HTTP Request| EntryPoint[public/index.php]
    EntryPoint -->|Application::builder| App[Application Kernel]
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

## Documentation Index

Explore the topic guides below:

1. [**Getting Started**](getting-started.md)
   * Requirements, installation, project structure, minimal `public/index.php` bootstrap, and your first controller.
2. [**Configuration & Environment**](configuration.md)
   * `ConfigFactory`, `EnvInterface` getters, `.env` file management, production compilation (`dump_env.php`), and cache clearing (`clear_cache.php`).
3. [**Dependency Injection Container**](dependency-injection.md)
   * PHP-DI integration, `ContainerFactory`, autowiring, application definition overrides, and the Property class configuration pattern.
4. [**Routing & Controllers**](routing-and-controllers.md)
   * Route attributes, URL parameters, `BaseController` helper methods, and production route caching.
5. [**Middleware Pipeline**](middleware.md)
   * PSR-15 middleware architecture, built-in pipeline middlewares, and creating custom middlewares.
6. [**Request Hydration & Validation**](validation.md)
   * DTO hydration with `RequestHydrator`, constraint attributes (`#[Email]`, `#[NotBlank]`, etc.), and custom validators.
7. [**Security & Authentication**](security.md)
   * Authentication pipeline, Bearer token, API Key, Cookie authenticators, password hashing (`PasswordHasherInterface`), typed `IdentityInterface` DTOs, and CORS configuration.
8. [**Database & Transactions**](database.md)
   * `DatabaseInterface`, `PdoDatabase`, executing SQL queries, and transaction closures.
9. [**HTTP Client & Integrations**](http-client.md)
   * Outgoing requests with `AbstractHttpClient`, URL parameter interpolation, Guzzle retries with backoff, and `HttpClientException` handling.
10. [**Error Handling & Exception Reference**](error-handling.md)
    * Complete `HttpException` hierarchy reference, `HttpExceptionInterface`, creating custom domain exceptions, debug vs. production error masking, and content negotiation.
11. [**Logging & Caching**](logging-and-cache.md)
    * Monolog setup, request correlation IDs, sensitive data redaction, FingersCrossed error dumps, PSR-16 `FileCacheAdapter`, and cache pruning.
12. [**Advanced Features**](advanced-features.md)
    * Distributed Saga transactions, asynchronous post-response background jobs, pagination helpers, Smarty view rendering, and concurrency resource locking (`LockInterface`).
13. [**Modular Extensions**](extensions.md)
    * Pluggable architecture with `ExtensionInterface`, decoupled libraries, custom cache adapters, error monitoring integrations, and `ApplicationBuilder::withExtension()`.
14. [**Production Readiness & Performance**](production.md)
    * The 3 pillars of production compilation (Environment, DI Container, Route tables), deployment checklist, and scheduled maintenance.
15. [**Architecture & Design Principles**](architecture.md)
    * Spring Boot inspired 4-tier architecture, domain immutability with PHP 8.5 `readonly` classes, and PSR interoperability boundaries.
16. [**Security & Hardening Best Practices**](security-best-practices.md)
    * Argon2id password hashing, sensitive log redaction, role-based authorization (RBAC), SQL injection prevention, and concurrency locking.
17. [**REST API Standards & Best Practices**](best-practices.md)
    * The thin controller pattern, semantic HTTP status codes, pagination envelopes with `PagedResult`, and configuration hygiene.
