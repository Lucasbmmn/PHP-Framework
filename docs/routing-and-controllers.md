# Routing & Controllers

The framework features a fast, attribute-driven routing engine powered by [FastRoute](https://github.com/nikic/FastRoute) and a rich base controller ([`BaseController`](../src/Presentation/Controller/BaseController.php)) with built-in response shortcuts and request validation.

---

## Route Attributes

Routes are declared directly above controller classes and methods using PHP attributes:

```php
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Delete;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Get;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Patch;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Post;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Put;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
```

### Available Attributes

| Attribute                                     | HTTP Methods  | Description                                                         |
|-----------------------------------------------|---------------|---------------------------------------------------------------------|
| `#[Get('/path')]`                             | `GET`         | Handles HTTP GET requests                                           |
| `#[Post('/path')]`                            | `POST`        | Handles HTTP POST requests                                          |
| `#[Put('/path')]`                             | `PUT`         | Handles HTTP PUT requests                                           |
| `#[Patch('/path')]`                           | `PATCH`       | Handles HTTP PATCH requests                                         |
| `#[Delete('/path')]`                          | `DELETE`      | Handles HTTP DELETE requests                                        |
| `#[Route('/path', methods: ['GET', 'POST'])]` | Any specified | Flexible route attribute for custom methods or class-level prefixes |

---

## Route Auto-Discovery & Production Route Caching

* **Auto-Discovery in Development**: In development, [`AttributeRouteLoader`](../src/Presentation/Routing/AttributeRouteLoader.php) dynamically scans controller classes in your `src/` directory on each request, enabling instant hot-reloading when modifying routes.
* **Ahead-of-Time Compilation in Production**: When `app.env` is set to `'production'` (or `'prod'`), [`RouterFactory`](../src/Presentation/Routing/RouterFactory.php) automatically compiles the discovered route table into optimized PHP files inside `app.cache_dir`.

---

## Route Prefixes and Path Parameters

### Class-Level Prefixes
Placing `#[Route('/prefix')]` on a class prefixes all route paths within that controller:

```php
namespace App\Controller;

use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Get;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Post;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[Route('/api/v1/articles')]
final readonly class ArticleController extends BaseController
{
    // Matches: GET /api/v1/articles
    #[Get('')]
    public function list(ServerRequestInterface $request): ResponseInterface
    {
        return $this->ok(['articles' => []]);
    }

    // Matches: POST /api/v1/articles
    #[Post('')]
    public function create(ServerRequestInterface $request): ResponseInterface
    {
        return $this->created(['status' => 'created']);
    }
}
```

### Path Parameters and Typed Argument Injection
FastRoute path parameters use `{paramName}` syntax and can optionally include regex constraints. Controller action methods can declare typed parameters matching route variables directly. The framework automatically parses, casts, and injects:

* **Scalar primitives**: `int`, `float`, `string`, `bool` (boolean strings like `'true'`, `'false'`, `'1'`, `'0'`).
* **Backed Enums**: Automatically hydrated from the matched route string or integer using `BackedEnum::from()`.
* **PSR-7 Server Request**: `ServerRequestInterface` can be injected at any position in the parameter list.
* **Nullable & Default Values**: Optional parameters (`?string $filter = null`, `int $limit = 20`) fallback to defaults when absent.

```php
enum UserStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}

#[Route('/api/v1/users')]
final readonly class UserController extends BaseController
{
    // Typed parameter injection: $id is automatically resolved and cast to int
    #[Get('/{id:\d+}')]
    public function getById(int $id): ResponseInterface
    {
        return $this->ok(['userId' => $id]);
    }

    // Backed Enum injection: automatically hydrated from the route string into UserStatus::from($status)
    #[Get('/status/{status}')]
    public function listByStatus(UserStatus $status): ResponseInterface
    {
        return $this->ok(['status' => $status->value]);
    }

    // Combine route variables and ServerRequestInterface in any order
    #[Get('/by-username/{username:[a-zA-Z0-9_-]+}')]
    public function getByUsername(string $username, ServerRequestInterface $request): ResponseInterface
    {
        return $this->ok(['username' => $username]);
    }
}
```

---

## `BaseController` Overview

All API controllers should extend `Lucasbmmn\Framework\Presentation\Controller\BaseController`. It provides helper methods for formatting responses, handling pagination, and validating requests.

```mermaid
classDiagram
    class BaseController {
        #respond(data, format, status, headers, options) ResponseInterface
        #json(data, status, headers, options) ResponseInterface
        #html(html, status, headers, options) ResponseInterface
        #redirect(url, status) ResponseInterface
        #render(template, data, status, engine, headers, options) ResponseInterface
        #validateRequest(request, dtoClass) object
        #getPageRequest(request, defaultLimit, maxLimit) PageRequest
        #ok(body, format, headers, options) ResponseInterface
        #created(body, format, headers, options) ResponseInterface
        #accepted(body, format, headers, options) ResponseInterface
        #noContent() ResponseInterface
        #badRequest(body, format, headers, options) ResponseInterface
        #unauthorized(body, format, headers, options) ResponseInterface
        #forbidden(body, format, headers, options) ResponseInterface
        #notFound(body, format, headers, options) ResponseInterface
        #conflict(body, format, headers, options) ResponseInterface
    }
```

---

## HTTP Response Helpers

`BaseController` includes methods mapped to common HTTP status codes:

### Success Responses

```php
// HTTP 200 OK (default JSON)
return $this->ok(['data' => $item]);

// HTTP 201 Created
return $this->created(['id' => $newId, 'name' => 'Widget']);

// HTTP 202 Accepted (for queued/async jobs)
return $this->accepted(['job_id' => 'job_12345', 'status' => 'queued']);

// HTTP 204 No Content (empty body)
return $this->noContent();
```

### Error Responses

```php
// HTTP 400 Bad Request
return $this->badRequest(['error' => 'Invalid parameters']);

// HTTP 401 Unauthorized
return $this->unauthorized(['error' => 'Authentication required']);

// HTTP 403 Forbidden
return $this->forbidden(['error' => 'Access denied']);

// HTTP 404 Not Found
return $this->notFound(['error' => 'Resource not found']);

// HTTP 409 Conflict
return $this->conflict(['error' => 'Email already registered']);
```

---

## HTML and Template Rendering

To return raw HTML or render a Smarty template:

```php
// Raw HTML string
#[Get('/welcome')]
public function welcome(ServerRequestInterface $request): ResponseInterface
{
    return $this->html('<h1>Welcome to our API</h1>');
}

// Render Smarty template (looks for templates/dashboard.tpl)
#[Get('/dashboard')]
public function dashboard(ServerRequestInterface $request): ResponseInterface
{
    return $this->render('dashboard.tpl', [
        'pageTitle' => 'Admin Dashboard',
        'stats'     => ['users' => 120, 'orders' => 45],
    ]);
}

// HTTP 302 Redirect
#[Get('/legacy-login')]
public function legacyLogin(ServerRequestInterface $request): ResponseInterface
{
    return $this->redirect('/login', status: 301);
}
```

---

## Request Validation Helper

`BaseController::validateRequest()` hydrates the incoming request data (query parameters and JSON body) into your strongly-typed DTO and executes constraint validation rules:

```php
use App\Dto\CreateUserRequestDto;

#[Post('/api/users')]
public function create(ServerRequestInterface $request): ResponseInterface
{
    /** @var CreateUserRequestDto $dto */
    $dto = $this->validateRequest($request, CreateUserRequestDto::class);

    $user = $this->userService->createUser($dto);
    return $this->created($user);
}
```

*(See the [Validation Guide](validation.md) for full details on constraint attributes and DTO structure).*

---

## Pagination Helper

`BaseController::getPageRequest()` parses `?page=`, `?offset=`, and `?limit=` (or `?per_page=`) from the query string:

```php
#[Get('/api/products')]
public function listProducts(ServerRequestInterface $request): ResponseInterface
{
    $pageRequest = $this->getPageRequest($request, defaultLimit: 20, maxLimit: 100);

    $pagedResult = $this->productService->getPaginatedProducts($pageRequest);

    return $this->ok($pagedResult);
}
```
