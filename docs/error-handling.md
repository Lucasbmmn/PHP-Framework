# Error Handling & Exception Reference

The framework provides a unified exception-handling pipeline powered by [`ErrorHandlerMiddleware`](../src/Presentation/Middleware/ErrorHandlerMiddleware.php). It supports **domain exception mapping via `ExceptionHandlerRegistryInterface`**, **framework HTTP exceptions (`HttpExceptionInterface`)**, and **automatic sanitization of unhandled runtime errors**.

---

## Error Handling Architecture

```mermaid
flowchart TD
    App[Controller / Service / Middleware] -->|Throws Exception| ErrorHandler[ErrorHandlerMiddleware]
    ErrorHandler --> CheckHttp{Implements<br/>HttpExceptionInterface?}
    
    CheckHttp -->|"Yes (HTTP Layer Error)"| ResolveHttp[Read Status, Error & Code from Exception]
    CheckHttp -->|No| CheckRegistry{"Mapped in<br/>ExceptionHandlerRegistry?"}
    
    CheckRegistry -->|"Yes (Domain / Infra Exception)"| ResolveRegistry["Read Status, Error, Code & Violations from Registry"]
    CheckRegistry -->|"No (Unhandled Throwable)"| LogCrit[Log CRITICAL with Full Stack Trace]
    
    ResolveHttp --> Check5xx{Status >= 500?}
    ResolveRegistry --> Check5xx
    
    Check5xx -->|Yes| LogErr[Log ERROR with Full Stack Trace]
    Check5xx -->|No| LogWarn[Log WARNING with Request ID]
    LogCrit --> MaskMsg[Mask message if debug=false to 'An unexpected error occurred.']
    
    LogErr --> FormatResponse[Format ErrorResponseDto DTO]
    LogWarn --> FormatResponse
    MaskMsg --> FormatResponse
    
    FormatResponse --> CheckAccept{Accept header text/html?}
    CheckAccept -->|Yes| RenderHTML[Render Smarty error template e.g. 404.tpl]
    CheckAccept -->|No| RenderJSON[Return JSON ErrorResponseDto]
```

---

## 1. Clean Domain Exceptions & Exception Handler Registry (Recommended)

In clean architecture, domain and application services should never depend on HTTP presentation details. Domain exceptions should not have HTTP annotations, status codes, or HTTP exception parent classes.

Instead, domain exceptions implement clean marker interfaces (such as `ValidationExceptionInterface` or `NotFoundExceptionInterface`), and the presentation layer's [`ExceptionHandlerRegistryInterface`](../src/Presentation/Exception/ExceptionHandlerRegistryInterface.php) maps them to HTTP responses.

### Built-in Framework Mappings

The framework's `ExceptionHandlerRegistry` provides automatic default mappings for core marker interfaces and infrastructure exceptions:

| Exception / Interface                                                                           | HTTP Status                 | Default Error Code    | Additional Behavior                                                    |
|:------------------------------------------------------------------------------------------------|:----------------------------|:----------------------|:-----------------------------------------------------------------------|
| [`InvalidOperationExceptionInterface`](../src/Exception/InvalidOperationExceptionInterface.php) | `400` Bad Request           | `INVALID_OPERATION`   | Domain invariant violation or invalid operation for current state      |
| [`UnauthorizedExceptionInterface`](../src/Exception/UnauthorizedExceptionInterface.php)         | `401` Unauthorized          | `UNAUTHORIZED`        | Domain authentication / missing identity                               |
| [`AccessDeniedExceptionInterface`](../src/Exception/AccessDeniedExceptionInterface.php)         | `403` Forbidden             | `ACCESS_DENIED`       | Domain authorization / permissions rejection                           |
| [`NotFoundExceptionInterface`](../src/Exception/NotFoundExceptionInterface.php)                 | `404` Not Found             | `RESOURCE_NOT_FOUND`  | User-facing resource not found response                                |
| [`ConflictExceptionInterface`](../src/Exception/ConflictExceptionInterface.php)                 | `409` Conflict              | `RESOURCE_CONFLICT`   | Domain state or duplicate constraint conflict                          |
| [`ValidationExceptionInterface`](../src/Validation/Exception/ValidationExceptionInterface.php)  | `422` Unprocessable Content | `VALIDATION_FAILED`   | Automatically extracts validation violations via `$e->getViolations()` |
| [`QuotaExceededExceptionInterface`](../src/Exception/QuotaExceededExceptionInterface.php)       | `429` Too Many Requests     | `QUOTA_EXCEEDED`      | Business quota, usage limit, or allowance exceeded                     |
| [`BadGatewayExceptionInterface`](../src/Exception/BadGatewayExceptionInterface.php)             | `502` Bad Gateway           | `UPSTREAM_HTTP_ERROR` | Upstream service communication failure (e.g. `HttpClientException`)    |

### Example 1: Domain Exception implementing a Marker Interface

```php
namespace App\User\Exception;

use DomainException;
use Lucasbmmn\Framework\Exception\NotFoundExceptionInterface;

final class UserNotFoundException extends DomainException implements NotFoundExceptionInterface
{
    public function __construct(int $id)
    {
        parent::__construct("User #$id was not found.");
    }
}
```

Because `UserNotFoundException` implements `NotFoundExceptionInterface`, `ErrorHandlerMiddleware` automatically catches it and returns HTTP 404 with error code `'RESOURCE_NOT_FOUND'` without any extra configuration.

#### In the Service (Pure Domain Logic):
```php
namespace App\User\Service;

use App\User\Entity\User;
use App\User\Exception\UserNotFoundException;
use App\User\Repository\UserRepository;

final readonly class UserService
{
    public function __construct(private UserRepository $userRepo) {}

    public function getUser(int $id): User
    {
        return $this->userRepo->findById($id)
            ?? throw new UserNotFoundException($id);
    }
}
```

#### In the Controller (Zero Boilerplate):
```php
namespace App\User\Controller;

use App\User\Service\UserService;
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
        private UserService $userService,
    ) {
        parent::__construct($responseFactory, $requestHydrator, $responseFormatter);
    }

    #[Get('/{id:\d+}')]
    public function show(ServerRequestInterface $request): ResponseInterface
    {
        $id = (int) $request->getAttribute('id');

        // Clean one-liner: if user doesn't exist, ErrorHandlerMiddleware handles the 404
        $user = $this->userService->getUser($id);

        return $this->ok($user);
    }
}
```

When `UserNotFoundException` is thrown, `ErrorHandlerMiddleware` automatically outputs:

```json
{
  "status": 404,
  "error": "Not Found",
  "code": "RESOURCE_NOT_FOUND",
  "message": "User #42 was not found.",
  "path": "/api/users/42",
  "request_id": "req_65d8a9f1b2c3d",
  "timestamp": "2026-08-23T21:34:18Z"
}
```

### Example 2: Custom Mapping in ExceptionHandlerRegistry

Register custom mappings or dynamic handler closures on `ExceptionHandlerRegistryInterface` during application bootstrap in `public/index.php` via `withExceptionHandling()`:

```php
// public/index.php
use App\Payment\Exception\PaymentDeclinedException;
use App\Order\Exception\InventoryAllocationException;
use Lucasbmmn\Framework\Application\ApplicationBuilder;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistryInterface;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionMapping;

$app = new ApplicationBuilder(dirname(__DIR__))
    ->withExceptionHandling(function (ExceptionHandlerRegistryInterface $registry) {
        // Direct class-to-status mapping:
        $registry->map(
            PaymentDeclinedException::class,
            HttpStatus::PAYMENT_REQUIRED,
            'PAYMENT_DECLINED'
        );

        // Dynamic handler callback for complex exceptions with field violations:
        $registry->registerHandler(
            InventoryAllocationException::class,
            fn(InventoryAllocationException $e) => new ExceptionMapping(
                status: HttpStatus::CONFLICT,
                errorCode: 'INSUFFICIENT_STOCK',
                violations: $e->getUnavailableItems()
            )
        );
    })
    ->build();
```

---

## 2. Built-in HTTP Exceptions (`HttpExceptionInterface`)

The framework provides concrete HTTP exceptions for presentation-layer components (such as **Middlewares**, **Guards**, **Validators**, and **Param Converters**) where returning a controller response is not possible.

All built-in HTTP exceptions extend `Lucasbmmn\Framework\Presentation\Exception\HttpException` (which implements `Lucasbmmn\Framework\Presentation\Exception\HttpExceptionInterface`):

| Exception Class                     | HTTP Status | Error Name            | Default Error Code      | Typical Usage                                                                   |
|:------------------------------------|:------------|:----------------------|:------------------------|:--------------------------------------------------------------------------------|
| **`BadRequestException`**           | `400`       | Bad Request           | `BAD_REQUEST`           | Malformed request payload, unparseable body, or invalid syntax.                 |
| **`UnauthorizedException`**         | `401`       | Unauthorized          | `UNAUTHORIZED`          | Authentication token missing, expired, or invalid.                              |
| **`NotFoundException`**             | `404`       | Not Found             | `NOT_FOUND`             | Route or URL does not exist.                                                    |
| **`MethodNotAllowedException`**     | `405`       | Method Not Allowed    | `METHOD_NOT_ALLOWED`    | Route exists but HTTP method (e.g. POST vs GET) is unsupported.                 |
| **`UnprocessableContentException`** | `422`       | Unprocessable Content | `UNPROCESSABLE_CONTENT` | Semantic presentation validation or unprocessable content base.                 |
| **`BadGatewayException`**           | `502`       | Bad Gateway           | `BAD_GATEWAY`           | Presentation-level gateway or upstream failure.                                 |

> [!NOTE]
> Outgoing HTTP failures from upstream integrations throw [`HttpClientException`](../src/Infrastructure/Http/Exception/HttpClientException.php), which implements [`BadGatewayExceptionInterface`](../src/Exception/BadGatewayExceptionInterface.php) and is mapped to HTTP 502 Bad Gateway by default via [`ExceptionHandlerRegistry`](../src/Presentation/Exception/ExceptionHandlerRegistry.php).

### Example: Using in Middleware

```php
namespace App\Middleware;

use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class AuthMiddleware implements MiddlewareInterface
{
    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $token = $request->getHeaderLine('Authorization');
        if ($token === '') {
            throw new UnauthorizedException('Missing Authorization header.', 'TOKEN_MISSING');
        }

        return $handler->handle($request);
    }
}
```

---

## 3. Framework Base Exceptions & Marker Interface Hierarchy

All framework exceptions implement [`FrameworkExceptionInterface`](../src/Exception/FrameworkExceptionInterface.php), allowing application-wide catching of all framework-originated errors.

```
FrameworkExceptionInterface (Marker Interface extends Throwable)
│
├── HttpExceptionInterface (Presentation Contract)
│   └── HttpException (extends RuntimeException implements HttpExceptionInterface)
│       ├── BadRequestException
│       ├── UnauthorizedException (implements UnauthorizedExceptionInterface)
│       ├── NotFoundException (implements NotFoundExceptionInterface)
│       ├── MethodNotAllowedException
│       ├── UnprocessableContentException
│       └── BadGatewayException (implements BadGatewayExceptionInterface)
│
├── ValidationExceptionInterface (Domain / Validation Contract)
│   └── ValidationException (extends RuntimeException implements ValidationExceptionInterface)
│
├── NotFoundExceptionInterface (Domain / Core Contract)
├── ConflictExceptionInterface (Domain / Core Contract)
├── AccessDeniedExceptionInterface (Domain / Core Contract)
├── UnauthorizedExceptionInterface (Domain / Core Contract)
├── BadGatewayExceptionInterface (Core / Upstream Gateway Contract)
│
└── Subsystem Exceptions (extend RuntimeException implements FrameworkExceptionInterface):
    ├── HttpClientException (Infrastructure, implements BadGatewayExceptionInterface)
    ├── LockException (Infrastructure)
    ├── PropertyBindingException (Configuration/Property)
    ├── SagaException (Workflow/Saga)
    └── PasswordHashingException (Security)
```

| Exception                        | Namespace Scope                                     | Base Class                 | Marker Interface               | Description                                                               |
|:---------------------------------|:----------------------------------------------------|:---------------------------|:-------------------------------|:--------------------------------------------------------------------------|
| **`HttpException`**              | `Lucasbmmn\Framework\Presentation\Exception`        | `\RuntimeException`        | `HttpExceptionInterface`       | Base presentation exception for HTTP responses (4xx/5xx).                 |
| **`ValidationException`**        | `Lucasbmmn\Framework\Validation\Exception`          | `\RuntimeException`        | `ValidationExceptionInterface` | Domain exception thrown on constraint validation failures.                |
| **`PropertyBindingException`**   | `Lucasbmmn\Framework\Property\Exception`            | `\RuntimeException`        | `FrameworkExceptionInterface`  | Thrown when configuration binding or type casting fails during hydration. |
| **`HttpClientException`**        | `Lucasbmmn\Framework\Infrastructure\Http\Exception` | `\RuntimeException`        | `FrameworkExceptionInterface`  | Upstream HTTP request failure (mapped to 502 in presentation registry).   |
| **`LockException`**              | `Lucasbmmn\Framework\Infrastructure\Lock\Exception` | `\RuntimeException`        | `FrameworkExceptionInterface`  | General resource locking failure.                                         |
| **`LockAcquisitionException`**   | `Lucasbmmn\Framework\Infrastructure\Lock\Exception` | `LockException`            | `FrameworkExceptionInterface`  | Thrown when a resource lock cannot be acquired.                           |
| **`PasswordHashingException`**   | `Lucasbmmn\Framework\Security\Password\Exception`   | `\RuntimeException`        | `FrameworkExceptionInterface`  | Password hashing or verification error.                                   |
| **`InvalidPasswordException`**   | `Lucasbmmn\Framework\Security\Password\Exception`   | `PasswordHashingException` | `FrameworkExceptionInterface`  | Password does not match hash.                                             |
| **`SagaException`**              | `Lucasbmmn\Framework\Saga\Exception`                | `\RuntimeException`        | `FrameworkExceptionInterface`  | Saga workflow step failed and compensation triggered.                     |
| **`SagaStepExecutionException`** | `Lucasbmmn\Framework\Saga\Exception`                | `SagaException`            | `FrameworkExceptionInterface`  | Specific saga step failed during forward execution.                       |

---

## 4. Debug Mode vs. Production Mode

`ErrorHandlerMiddleware` adjusts error detail based on the `app.debug` configuration setting:

### In Development (`app.debug = true`)
* Exception messages include exact file paths and line numbers (e.g. `"... in /app/src/Order/Service/OrderService.php:84"`).
* Full details are displayed for debugging.

### In Production (`app.debug = false`)
* Uncaught `Throwable` errors and internal 500 errors are automatically masked as `"An unexpected error occurred."` to prevent leaking sensitive infrastructure or database details to clients.
* Full stack traces are still recorded in structured logs (`var/log/errors/`) with the unique `request_id`.

---

## 5. Content Negotiation (JSON vs. HTML)

`ErrorHandlerMiddleware` inspects the request `Accept` header:
* **`Accept: application/json` (or default)**: Formats error into a JSON `ErrorResponseDto` DTO.
* **`Accept: text/html`**: Looks up template in `view.error_templates` in `config/config.php` (e.g. `404 => 'errors/404.tpl'`) and renders via Smarty.

---

## 6. Constructing Structured Errors via `ErrorResponseDto`

The presentation layer provides an immutable [`ErrorResponseDto`](../src/Presentation/Dto/ErrorResponseDto.php) representing standardized RFC 7807 / RFC 9457 error response payloads. It can be instantiated directly via its constructor (using named arguments) or progressively transformed via immutable withers.

### Schema & Nullability Rationale

| Field        | Type                    | Nullable? | Default                             | RFC 7807 / 9457 Equivalent | Rationale                                                                                                                         |
|:-------------|:------------------------|:---------:|:------------------------------------|:---------------------------|:----------------------------------------------------------------------------------------------------------------------------------|
| `status`     | `HttpStatus`            |  **No**   | `HttpStatus::INTERNAL_SERVER_ERROR` | `status`                   | **Mandatory:** Every HTTP error envelope must declare its HTTP status code enum.                                                  |
| `error`      | `string`                |  **No**   | (Computed)                          | `title`                    | **Mandatory:** Canonical RFC HTTP reason phrase automatically resolved from `status->phrase()` (e.g. `NOT_FOUND => 'Not Found'`). |
| `message`    | `?string`               |  **Yes**  | `null`                              | `detail`                   | **Optional:** Specific occurrence explanation. Omitted from JSON when null/empty to allow concise error responses.                |
| `code`       | `?string`               |  **Yes**  | `null`                              | Extension (`code`)         | **Optional:** Application-specific machine-readable error code (e.g. `'OUT_OF_STOCK'`). Omitted when null.                        |
| `violations` | `?array<string, mixed>` |  **Yes**  | `null`                              | `invalid-params`           | **Optional:** Field-level validation violations. Only populated and included in JSON for validation failures (e.g. 422).          |
| `requestId`  | `?string`               |  **Yes**  | `null`                              | Extension (`request_id`)   | **Optional:** Request correlation ID. Included when correlation tracking or `X-Request-Id` is present.                            |
| `path`       | `?string`               |  **Yes**  | `null`                              | `instance`                 | **Optional:** Request URI path where the error originated.                                                                        |
| `timestamp`  | `DateTimeImmutable`     |  **No**   | `new DateTimeImmutable()`           | Extension                  | **Mandatory:** ISO 8601 (ATOM) timestamp indicating when the error occurred.                                                      |

---

### Instantiation Patterns

#### Pattern A: Direct Constructor (Named or Positional Arguments)

```php
use Lucasbmmn\Framework\Presentation\Dto\ErrorResponseDto;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;

// Minimal error by status (auto-resolves error title to 'Not Found' and generates timestamp)
$notFoundDto = new ErrorResponseDto(status: HttpStatus::NOT_FOUND);

// Positional shorthand (status, message)
$badRequestDto = new ErrorResponseDto(HttpStatus::BAD_REQUEST, 'Invalid payload received.');

// Comprehensive error with named arguments
$validationDto = new ErrorResponseDto(
    status: HttpStatus::UNPROCESSABLE_ENTITY,
    message: 'Validation failed for user registration.',
    code: 'VALIDATION_FAILED',
    violations: ['email' => ['Invalid email address.']],
    requestId: 'req_12345',
    path: '/api/v1/users',
);
```

#### Pattern B: Fluent Immutable Withers

```php
use Lucasbmmn\Framework\Presentation\Dto\ErrorResponseDto;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;

$dto = new ErrorResponseDto(status: HttpStatus::UNPROCESSABLE_ENTITY)
    ->withMessage('Validation failed for the submitted entity.')
    ->withCode('VALIDATION_FAILED')
    ->addViolation('email', 'Email format is invalid.')
    ->addViolation('password', 'Password must be at least 8 characters.')
    ->withRequestId('req_abc123')
    ->withPath('/api/v1/users');
```

---

### Available `ErrorResponseDto` Withers & Helpers

All withers return an independent clone using PHP 8.5 `clone($this, [...])` and are annotated with `#[NoDiscard]`:

| Method                                                 | Description                                                                             |
|:-------------------------------------------------------|:----------------------------------------------------------------------------------------|
| `withStatus(HttpStatus $status): static`               | Returns a clone with the updated HTTP status enum (error phrase updates automatically). |
| `withMessage(?string $message): static`                | Sets a descriptive error message.                                                       |
| `withCode(?string $code): static`                      | Sets a domain-specific string error code (e.g. `'OUT_OF_STOCK'`).                       |
| `withViolations(?array $violations): static`           | Sets the full mapping of field violation messages.                                      |
| `addViolation(string $field, string $message): static` | Appends a single violation message for the specified field.                             |
| `withRequestId(?string $requestId): static`            | Associates the error with a unique request identifier (`X-Request-Id`).                 |
| `withPath(?string $path): static`                      | Associates the error with the requested URI path.                                       |
| `withTimestamp(DateTimeImmutable $timestamp): static`  | Sets the error occurrence timestamp.                                                    |
| `resolveDefaultError(HttpStatus $status): string`      | Static helper resolving standard HTTP status enum to canonical RFC reason phrase.       |

---

### JSON Serialization Output

#### Minimal Payload (e.g. Generic 500 or 404):

```json
{
  "status": 500,
  "error": "Internal Server Error",
  "timestamp": "2026-09-20T12:00:00+00:00"
}
```

#### Full Payload with Details & Violations:

```json
{
  "status": 422,
  "error": "Unprocessable Content",
  "timestamp": "2026-09-20T12:00:00+00:00",
  "code": "VALIDATION_FAILED",
  "message": "Validation failed for the submitted entity.",
  "violations": {
    "email": ["Email format is invalid."],
    "password": ["Password must be at least 8 characters."]
  },
  "path": "/api/v1/users",
  "request_id": "req_abc123"
}
```

