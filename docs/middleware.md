# Middleware Pipeline

The framework implements a standards-compliant [PSR-15](https://www.php-fig.org/psr/psr-15/) HTTP server middleware pipeline. Requests pass sequentially through a stack of middlewares before reaching the controller, and the resulting response flows back out through the stack.

---

## Architecture Overview

```mermaid
flowchart TD
    Req([PSR-7 ServerRequest]) --> M1[RequestIdMiddleware]
    M1 --> M2[RequestLoggingMiddleware]
    M2 --> M3[HttpsRedirectMiddleware]
    M3 --> M4[CorsMiddleware]
    M4 --> M5[ResponseHeaderMiddleware]
    M5 --> M6[ErrorHandlerMiddleware]
    M6 --> M7[PathPrefixMiddleware]
    M7 --> M8[JsonBodyParserMiddleware]
    M8 --> M9[QueryParameterParserMiddleware]
    M9 --> M10[AuthMiddleware]
    M10 --> Fallback[RouterHandler / Controller]
    
    Fallback -->|PSR-7 Response| M10
    M10 --> M9
    M9 --> M8
    M8 --> M7
    M7 --> M6
    M6 --> M5
    M5 --> M4
    M4 --> M3
    M3 --> M2
    M2 --> M1
    M1 --> Resp([Final PSR-7 Response])
```

---

## Built-in Middlewares

The framework ships with the following built-in middlewares in `src/Presentation/Middleware`:

| Middleware                           | Order    | Purpose                                                                                                                                                                                      |
|--------------------------------------|----------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **`RequestIdMiddleware`**            | 1        | Reads or generates a unique `X-Request-Id`, binds it to the logging context, and appends it to response headers.                                                                             |
| **`RequestLoggingMiddleware`**       | 2        | Profiles request duration, logs incoming HTTP method and path, and logs response completion with status code and duration.                                                                   |
| **`HttpsRedirectMiddleware`**        | 3        | Enforces HTTPS by redirecting insecure HTTP requests (308 Permanent Redirect) and attaching HSTS headers. Supports reverse proxy headers (e.g. `X-Forwarded-Proto`).                         |
| **`CorsMiddleware`**                 | 4        | Handles Cross-Origin Resource Sharing (CORS) headers and short-circuits `OPTIONS` preflight requests.                                                                                        |
| **`ResponseHeaderMiddleware`**       | 5        | Injects global custom response headers (e.g. `X-Powered-By`, security headers).                                                                                                              |
| **`ErrorHandlerMiddleware`**         | 6        | Catches `HttpExceptionInterface` and generic `Throwable`, logs contextual errors with request ID, and converts exceptions into structured `ErrorResponseDto` DTOs (JSON or HTML).            |
| **`PathPrefixMiddleware`**           | 7        | Strips configured global API prefixes (e.g. `/api`) before routing.                                                                                                                          |
| **`JsonBodyParserMiddleware`**       | 8        | Automatically decodes `application/json` request bodies and attaches the array to `$request->withParsedBody()`. Throws `BadRequestException` (HTTP 400) if the payload is malformed JSON.    |
| **`QueryParameterParserMiddleware`** | 9        | Parses raw query strings into structured arrays according to REST conventions (repeated keys `?k=1&k=2`, JSON arrays `?k=[1,2]`, brackets `?k[]=1`), updating `$request->withQueryParams()`. |
| **`AuthMiddleware`**                 | 10       | Enforces authentication on non-whitelisted routes using the configured `AuthenticatorInterface`.                                                                                             |
| **`RouterHandler`**                  | Fallback | Terminal handler that matches the route with FastRoute and invokes the controller method.                                                                                                    |

---

## Customizing the Middleware Stack

By default, the framework configures the complete standard pipeline in the DI container. You can customize the pipeline directly through the [`ApplicationBuilder`](../src/Application/ApplicationBuilder.php) using `withMiddleware()` or `withPipeline()`:

### Adding Middleware via `ApplicationBuilder::withMiddleware()`

To append custom middlewares to the end of the standard pipeline:

```php
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Application\ApplicationBuilder;
use App\Middleware\CustomRateLimitMiddleware;
use App\Middleware\LocalizationMiddleware;

$app = new ApplicationBuilder()
    ->withMiddleware(CustomRateLimitMiddleware::class)
    ->withMiddleware(new LocalizationMiddleware())
    ->build();

$app->run(ServerRequest::fromGlobals());
```

### Full Pipeline Customization via `ApplicationBuilder::withPipeline()`

To reorder middlewares, insert them before/after standard middlewares, or conditionally add/remove steps, pass a customizer callable to `withPipeline()`:

```php
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Application\ApplicationBuilder;
use Lucasbmmn\Framework\Presentation\Middleware\PipelineBuilderInterface;
use Lucasbmmn\Framework\Presentation\Middleware\AuthMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\CorsMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\JsonBodyParserMiddleware;
use App\Middleware\ApiKeyMiddleware;
use App\Middleware\SecurityHeadersMiddleware;

$app = new ApplicationBuilder()
    ->withPipeline(fn(PipelineBuilderInterface $pipeline) => $pipeline
        ->insertBefore(AuthMiddleware::class, ApiKeyMiddleware::class)
        ->insertAfter(CorsMiddleware::class, SecurityHeadersMiddleware::class)
        ->remove(JsonBodyParserMiddleware::class)
    )
    ->build();

$app->run(ServerRequest::fromGlobals());
```

### Programmatic Assembly via `PipelineBuilder`

For standalone or dynamic pipeline configuration, the framework provides [`PipelineBuilder`](../src/Presentation/Middleware/PipelineBuilder.php) (implementing [`PipelineBuilderInterface`](../src/Presentation/Middleware/PipelineBuilderInterface.php)).

`PipelineBuilder` is **immutable**; each operation returns a new clone. Its constructor requires mandatory `ContainerInterface $container` and `RequestHandlerInterface $fallbackHandler`:

```php
use Lucasbmmn\Framework\Presentation\Middleware\PipelineBuilder;
use Lucasbmmn\Framework\Presentation\Middleware\PipelineBuilderInterface;

/** @var PipelineBuilderInterface $builder */
$builder = $container->get(PipelineBuilderInterface::class);

$handler = $builder
    ->add(RequestIdMiddleware::class)
    ->pipe(RequestLoggingMiddleware::class)
    ->addIf($isProduction, RateLimitMiddleware::class)
    ->insertBefore(AuthMiddleware::class, ApiKeyMiddleware::class)
    ->insertAfter(CorsMiddleware::class, SecurityHeadersMiddleware::class)
    ->remove(LegacyMiddleware::class)
    ->build();
```

#### Available `PipelineBuilder` Methods

| Method                                                                       | Description                                                                |
|:-----------------------------------------------------------------------------|:---------------------------------------------------------------------------|
| `add(string\|MiddlewareInterface $middleware)`                               | Appends a middleware class-string or instance to the end of the stack.     |
| `pipe(string\|MiddlewareInterface $middleware)`                              | Alias for `add()`.                                                         |
| `addIf(bool $condition, string\|MiddlewareInterface $middleware)`            | Appends middleware conditionally if `$condition` evaluates to `true`.      |
| `prepend(string\|MiddlewareInterface $middleware)`                           | Prepends middleware to the beginning of the stack (executes first).        |
| `insertBefore(string $targetClass, string\|MiddlewareInterface $middleware)` | Inserts middleware immediately before a specified target middleware class. |
| `insertAfter(string $targetClass, string\|MiddlewareInterface $middleware)`  | Inserts middleware immediately after a specified target middleware class.  |
| `remove(string $middlewareClass)`                                            | Removes all instances of the specified middleware class.                   |
| `has(string $middlewareClass): bool`                                         | Returns `true` if the specified middleware class is in the stack.          |
| `getMiddlewares(): array`                                                    | Returns the current ordered list of registered middlewares.                |
| `withContainer(ContainerInterface $container)`                               | Configures the PSR-11 container for lazy middleware resolution.            |
| `withFallbackHandler(RequestHandlerInterface $handler)`                      | Configures the terminal request handler (e.g. `RouterHandler`).            |
| `build(): RequestHandlerInterface`                                           | Builds the executable PSR-15 `RequestHandler`.                             |

---

## Creating a Custom Middleware

Custom middlewares implement `Psr\Http\Server\MiddlewareInterface`:

### Example: Rate-Limiting Middleware

```php
namespace App\Middleware;

use Lucasbmmn\Framework\Presentation\Exception\HttpException;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\SimpleCache\CacheInterface;

final readonly class CustomRateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(
        private CacheInterface $cache,
        private int $maxRequests = 60,
        private int $windowSeconds = 60,
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $clientIp = $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown';
        $cacheKey = 'rate_limit_' . md5($clientIp);

        $currentAttempts = (int) ($this->cache->get($cacheKey) ?? 0);

        if ($currentAttempts >= $this->maxRequests) {
            throw new class(
                message: 'Too many requests. Please try again later.',
                statusCode: 429,
                error: 'Too Many Requests',
                errorCode: 'RATE_LIMIT_EXCEEDED'
            ) extends HttpException {};
        }

        $this->cache->set($cacheKey, $currentAttempts + 1, $this->windowSeconds);

        $response = $handler->handle($request);

        return $response
            ->withHeader('X-RateLimit-Limit', (string) $this->maxRequests)
            ->withHeader('X-RateLimit-Remaining', (string) max(0, $this->maxRequests - $currentAttempts - 1));
    }
}
```

---

## Exception Handling Pipeline

`ErrorHandlerMiddleware` automatically catches all exceptions thrown in controllers and middlewares:

1. **`HttpExceptionInterface` (Presentation Exceptions)**:
   * Returns corresponding HTTP status codes (`400`, `401`, `403`, `404`, `405`, `409`, `422`, `500`, `502`, etc.).
   * In non-debug production mode, internal 500 error messages are masked as `"An unexpected error occurred."` for security.
2. **`ExceptionHandlerRegistryInterface` (Domain & Infrastructure Mappings)**:
   * Maps domain marker interfaces and custom exceptions to HTTP status codes (`ValidationExceptionInterface` => `422` with validation violations attached, `NotFoundExceptionInterface` => `404`, `HttpClientException` => `502`, etc.).
3. **Unhandled `Throwable`**:
   * Logs a `critical` log with the complete trace and request ID.
   * Returns a standard HTTP 500 Internal Server Error response.

### Error Response Payload Schema (JSON)

```json
{
  "status": 422,
  "error": "Unprocessable Content",
  "timestamp": "2026-08-23T21:34:18+00:00",
  "code": "VALIDATION_FAILED",
  "message": "Validation failed for request data",
  "violations": {
    "email": ["Value must be a valid email address."],
    "password": ["Length must be at least 8 characters."]
  }
}
```
