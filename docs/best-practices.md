# REST API Standards & Best Practices

This guide outlines standards and architectural conventions for building clean, consistent, and maintainable REST APIs with the **Framework**.

---

## 1. The Thin Controller Pattern

Controllers must focus strictly on HTTP transport concerns. A controller should never contain domain rules, direct database queries, or multi-step transaction handling.

### Ideal Controller Flow
1. Hydrate and validate input with `validateRequest()`.
2. Extract context parameters (e.g. route attributes, authenticated identity).
3. Delegate business operations to an injected domain service.
4. Return a semantic HTTP response (`ok()`, `created()`, `noContent()`, etc.).

```php
namespace App\Controller;

use App\Dto\CreateArticleRequestDto;
use App\Service\ArticleServiceInterface;
use App\User\Model\UserIdentity;
use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Get;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Post;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterInterface;
use Lucasbmmn\Framework\Validation\RequestHydratorInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[Route('/api/articles')]
final readonly class ArticleController extends BaseController
{
    public function __construct(
        ResponseFactoryInterface $responseFactory,
        RequestHydratorInterface $requestHydrator,
        ResponseFormatterInterface $responseFormatter,
        private ArticleServiceInterface $articleService,
    ) {
        parent::__construct($responseFactory, $requestHydrator, $responseFormatter);
    }

    #[Get('')]
    public function list(ServerRequestInterface $request): ResponseInterface
    {
        $pageRequest = $this->getPageRequest($request, defaultLimit: 20, maxLimit: 100);
        $pagedResult = $this->articleService->listArticles($pageRequest);

        return $this->ok($pagedResult);
    }

    #[Post('')]
    public function create(ServerRequestInterface $request): ResponseInterface
    {
        /** @var CreateArticleRequestDto $dto */
        $dto = $this->validateRequest($request, CreateArticleRequestDto::class);

        /** @var UserIdentity $identity */
        $identity = $request->getAttribute('auth_identity');

        $article = $this->articleService->createArticle($dto, (int) $identity->getIdentifier());

        return $this->created($article);
    }
}
```

---

## 2. Standardized HTTP Status Code Usage

Use semantic HTTP status codes matching RESTful API conventions:

| Status Code                   | BaseController Method                                                    | Scenario                                                                  |
|-------------------------------|--------------------------------------------------------------------------|---------------------------------------------------------------------------|
| **200 OK**                    | `$this->ok($data)`                                                       | Successful retrieval (`GET`), update (`PUT`/`PATCH`), or standard action. |
| **201 Created**               | `$this->created($data)`                                                  | Successful resource creation (`POST`).                                    |
| **202 Accepted**              | `$this->accepted($data)`                                                 | Request accepted for asynchronous/background processing.                  |
| **204 No Content**            | `$this->noContent()`                                                     | Successful action with no response body needed (e.g. `DELETE`).           |
| **400 Bad Request**           | `$this->badRequest($data)`                                               | Malformed query parameters or invalid client request semantics.           |
| **401 Unauthorized**          | `$this->unauthorized($data)`                                             | Missing or invalid authentication token/credentials.                      |
| **403 Forbidden**             | `$this->forbidden($data)`                                                | Authenticated user lacks permission for the requested resource.           |
| **404 Not Found**             | `$this->notFound($data)`                                                 | Resource or route does not exist.                                         |
| **409 Conflict**              | `$this->conflict($data)`                                                 | Resource state conflict (e.g. duplicate email, version mismatch).         |
| **422 Unprocessable Content** | Automatic / `ValidationException` / `$this->unprocessableContent($data)` | Request body failed constraint validation or semantic check.              |
| **500 Server Error**          | Unhandled `Throwable`                                                    | Unhandled server error.                                                   |
| **502 Bad Gateway**           | `HttpClientException` (`BadGatewayExceptionInterface`)                   | Upstream external API or microservice failure.                            |

---

## 3. Standardized Pagination with `PagedResult`

Always return paginated lists wrapped inside `Lucasbmmn\Framework\Pagination\PagedResult`. This ensures a standardized response envelope for frontend clients:

```php
use Lucasbmmn\Framework\Pagination\PagedResult;

$pagedResult = new PagedResult(
    items: $articles,
    totalItems: $totalCount,
    pageRequest: $pageRequest
);

return $this->ok($pagedResult);
```

### Serialized JSON Response:

```json
{
  "items": [
    {
      "id": 1,
      "title": "Getting Started with Modern PHP",
      "author": "Alice"
    },
    {
      "id": 2,
      "title": "Spring Boot Patterns in PHP",
      "author": "Bob"
    }
  ],
  "meta": {
    "total_items": 42,
    "page": 1,
    "offset": 0,
    "limit": 20,
    "total_pages": 3,
    "has_next_page": true,
    "has_previous_page": false
  }
}
```

---

## 4. Configuration & Environment Hygiene

* **Version Control Hygiene**:
  * Never commit `.env` containing production credentials.
  * Always maintain a `.env.example` file documenting all supported environment keys and their default values.
* **Encapsulate Settings in Property Classes**:
  * Avoid accessing raw `$config` arrays in services.
  * Define strongly-typed `*Properties` classes (e.g. `MailProperties`, `BillingProperties`) decorated with `#[Property]`, which are automatically discovered and hydrated by the DI container.
* **Production Optimization**:
  * Always execute `php vendor/bin/dump_env.php` during deployment pipelines to pre-compile `.env` variables into `var/cache/env.php`.

---

## 5. Database Transaction Discipline

Whenever an operation performs multiple write queries (`INSERT`, `UPDATE`, `DELETE`) that must succeed or fail together, wrap them in `executeTransaction()`:

```php
$this->db->executeTransaction(function (DatabaseInterface $db) use ($orderId, $paymentId) {
    $db->executeNonQuery(
        'UPDATE orders SET status = "paid" WHERE id = :id',
        ['id' => $orderId]
    );

    $db->executeNonQuery(
        'INSERT INTO payments (order_id, transaction_ref, paid_at) VALUES (:oid, :ref, NOW())',
        ['oid' => $orderId, 'ref' => $paymentId]
    );
});
```

---

## 6. Keeping Response Times Fast with Post-Response Async Tasks

Offload non-critical side effects (such as sending confirmation emails, notifying webhooks, or writing analytics) to background task execution so client responses are returned immediately:

```php
#[Post('/api/orders')]
public function createOrder(ServerRequestInterface $request): ResponseInterface
{
    $dto = $this->validateRequest($request, CreateOrderDto::class);
    $order = $this->orderService->createOrder($dto);

    // Dispatch email in the background; executed after connection is flushed
    $this->backgroundTaskRunner->dispatch(function () use ($order) {
        $this->mailer->sendOrderConfirmation($order);
    });

    // Client receives response immediately
    return $this->created($order);
}
```

---

## 7. Structuring Application Startup and Pipelines

Keep application startup, middleware configuration, and error formatting clear, maintainable, and predictable:

### 1. Unified Bootstrap (`ApplicationBuilder`)
* In `public/index.php`, prefer `new ApplicationBuilder($baseDir)->build()->run(ServerRequest::fromGlobals())` over manually setting up container factories, emitters, and request handlers.
* Keep `public/index.php` minimal; place module-level services in module `container.php` files rather than inlining them into the entrypoint.

### 2. Dynamic Middleware Assembly (`PipelineBuilder`)
* When assembling custom middleware stacks, use [`PipelineBuilder`](../src/Presentation/Middleware/PipelineBuilder.php) rather than manual array operations.
* Use `addIf()` for environment-specific middlewares (e.g. debugging, rate limiting).
* Remember that builders are immutable: always capture the returned clone (`$builder = $builder->add(...)`).

### 3. Consistent Error Payloads (`ErrorResponseDto`)
* When generating custom error envelopes outside automatic exception catching, use [`ErrorResponseDto`](../src/Presentation/Dto/ErrorResponseDto.php) withers (`withStatus`, `withMessage`, `addViolation`, etc.) to ensure responses automatically conform to RFC 7807/9457 with timestamps, request IDs, and formatted violation lists.


