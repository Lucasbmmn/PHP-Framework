# Architecture & Design Principles

The framework is engineered around modern PHP 8.5+ standards, strong static typing, immutable domain models, and architectural patterns inspired by the **Spring Boot** enterprise ecosystem.

---

## Architectural Philosophy

The framework adheres to four core design principles:

1. **Convention Over Configuration**: Sensible defaults for routing, dependency injection, and middleware execution, with effortless overrides when needed.
2. **Explicit, Strongly-Typed Boundaries**: Elimination of untyped associative arrays in domain services in favor of typed DTOs, Property classes, and value objects.
3. **Immutability by Default**: Leveraging PHP 8.5 `readonly` classes to prevent unexpected state mutations across request pipelines.
4. **PSR Compliance as First-Class Citizens**: Standards-based interoperability across HTTP messages (PSR-7), Containers (PSR-11), Middleware (PSR-15), Logging (PSR-3), Caching (PSR-16), and HTTP Factories (PSR-17).

---

## The Layered Architecture (Spring Boot Inspired)

The framework promotes a clean 4-tier layered architecture where each layer has a distinct, isolated responsibility:

```mermaid
flowchart TD
    subgraph Presentation Layer
        Controller[Controller Action extends BaseController]
        DTO_In[Request DTO & Constraints]
        Format[ResponseFormatter JSON / HTML]
    end

    subgraph "Domain & Application Layer"
        Service[Domain Service]
        DTO_Out[Response DTO / Models]
        Saga[Saga Orchestrator]
    end

    subgraph Infrastructure Layer
        Repository[Repository DatabaseInterface]
        Gateway[External Client AbstractHttpClient]
        Cache[CacheInterface / LockInterface]
    end

    subgraph Configuration Layer
        Props[Typed *Properties Class]
    end

    Controller -->|Hydrates & Validates| DTO_In
    Controller -->|Calls| Service
    Service -->|Injects| Props
    Service -->|Uses| Repository
    Service -->|Uses| Gateway
    Service -->|Uses| Cache
    Service -->|Coordinates| Saga
    Service -->|Returns| DTO_Out
    Controller -->|Formats Response| Format
```

### 1. Presentation Layer (`src/Controller/`, `src/Dto/`)
* **Role**: Handles HTTP transport concerns only.
* **Responsibilities**:
  * Receives PSR-7 `ServerRequestInterface`.
  * Hydrates and validates input via `BaseController::validateRequest(..., RequestDto::class)`.
  * Calls domain services with typed arguments.
  * Formats responses using `BaseController` helpers (`ok()`, `created()`, `json()`, `render()`).
* **Rule**: Controllers should never execute direct database queries or raw business transactions.

### 2. Domain & Application Layer (`src/Service/`, `src/Saga/`)
* **Role**: Encapsulates core business rules, transactional logic, and multi-step workflows.
* **Responsibilities**:
  * Orchestrates data flow between repositories, gateways, and caches.
  * Enforces business invariants and authorization checks.
  * Coordinates multi-step distributed operations using `SagaOrchestrator`.
  * Dispatches non-blocking tasks via `BackgroundTaskRunnerInterface`.
* **Rule**: Services are pure PHP classes independent of HTTP requests, making them reusable across CLI commands, workers, and API endpoints.

### 3. Infrastructure Layer (`src/Repository/`, `src/Infrastructure/`)
* **Role**: Interacts with external systems (Databases, Third-Party APIs, Filesystems, Cache backends).
* **Responsibilities**:
  * Executes SQL statements using `DatabaseInterface` (`executeQuery`, `executeQueryOne`, `executeNonQuery`).
  * Calls upstream HTTP endpoints extending `AbstractHttpClient`.
  * Interacts with PSR-16 cache adapters and OS resource locks (`LockInterface`).

### 4. Configuration Layer (`src/Property/`)
* **Role**: Type-safe configuration binding inspired by Spring Boot `@ConfigurationProperties`.
* **Responsibilities**:
  * Maps raw configuration array segments into strongly-typed `*Properties` classes (`AppProperties`, `SecurityProperties`, `DatabaseProperties`, custom service properties).
  * Injected directly into services and repositories, avoiding raw untyped `$config` arrays.

---

## PSR Standards Interoperability Map

The framework core acts as a high-performance orchestrator connecting standard PHP-FIG interfaces:

| Standard   | Framework Role               | Implementation / Integration                                                                                          |
|:-----------|:-----------------------------|:----------------------------------------------------------------------------------------------------------------------|
| **PSR-3**  | Logging Interface            | Monolog integration with `LoggerFactory`, `DynamicFingersCrossedHandler`, and `RequestIdProcessor`.                   |
| **PSR-7**  | HTTP Message Models          | `ServerRequestInterface`, `ResponseInterface`, `StreamInterface` via `guzzlehttp/psr7`.                               |
| **PSR-11** | Container Interface          | PHP-DI container factory with recursive module discovery (`container.php`) and autowiring.                            |
| **PSR-15** | Server Handlers & Middleware | `RequestHandlerInterface` and `MiddlewareInterface` pipeline with built-in CORS, Auth, RequestId, and Error handling. |
| **PSR-16** | Simple Cache                 | `FileCacheAdapter`, `LoggingCacheDecorator`, and `PrunableCacheInterface`.                                            |
| **PSR-17** | HTTP Factories               | PSR-17 factory bindings (`RequestFactoryInterface`, `ResponseFactoryInterface`, `StreamFactoryInterface`).            |

---

## Immutability & Modern PHP 8.5+ Patterns

### `readonly` Classes
All framework controllers, services, middlewares, and DTOs are declared as `readonly`. This prevents accidental state mutation after construction:

```php
// Every service is immutable and safe for concurrent execution
final readonly class OrderService implements OrderServiceInterface
{
    public function __construct(
        private DatabaseInterface $db,
        private OrderProperties $properties,
        private LoggerInterface $logger,
    ) {}
}
```

### Constructor Property Promotion
Eliminates boilerplate property definitions and assignments, keeping domain code concise:

```php
final readonly class UserIdentity implements IdentityInterface
{
    public function __construct(
        private int|string $id,
        public string $email,
        public string $fullName,
        private array $roles = ['ROLE_USER'],
    ) {}

    public function getIdentifier(): int|string { return $this->id; }
    public function getRoles(): array { return $this->roles; }
}
```

### Declarative PHP Attributes
Framework behaviors (routing, validation, configuration) are declared directly on code symbols using attributes:
* `#[Route]`, `#[Get]`, `#[Post]`, `#[Put]`, `#[Patch]`, `#[Delete]`
* `#[NotNull]`, `#[NotBlank]`, `#[Email]`, `#[Length]`, `#[Min]`, `#[Max]`, `#[Pattern]`
* `#[Property]` for type-safe configuration binding

### Immutable Builders & Withers

Complex component assemblies use immutable builders and DTOs. Every modification returns an independent copy:

```php
// Builders return modified clones
$pipeline = $builder
    ->add(RequestIdMiddleware::class)
    ->addIf($isProduction, RateLimitMiddleware::class)
    ->build();

// DTOs use withers directly without intermediate builders
$errorDto = new ErrorResponseDto(status: 404)
    ->withMessage('User #42 was not found.')
    ->withPath('/api/users/42');
```

* **[`ApplicationBuilder`](../src/Application/ApplicationBuilder.php)**: Orchestrates application bootstrap, DI overrides, and middleware registration.
* **[`PipelineBuilder`](../src/Presentation/Middleware/PipelineBuilder.php)**: Assembles the PSR-15 middleware stack with ordering operations (`add`, `prepend`, `insertBefore`, `insertAfter`, `remove`).
* **[`ErrorResponseDto`](../src/Presentation/Dto/ErrorResponseDto.php)**: Standardized RFC 7807/9457 error payload DTO with immutable withers (`withStatus`, `withMessage`, `addViolation`, etc.) and canonical reason phrase resolution.

