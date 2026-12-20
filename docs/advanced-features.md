# Advanced Features

This document covers advanced architectural patterns and features provided by the framework: **Saga Orchestration**, **Post-Response Asynchronous Tasks**, **Pagination**, **Smarty View Rendering**, and **Concurrency Control & Resource Locking**.

---

## 1. Saga Orchestration (Distributed Transactions)

The Saga pattern coordinates multi-step business transactions spanning multiple services, database records, or external APIs, ensuring eventual consistency by executing compensating rollback actions if any step fails.

```mermaid
flowchart TD
    Start([Execute Saga]) --> Step1[Step 1: Create Order]
    Step1 -->|Success| Step2[Step 2: Reserve Stock]
    Step2 -->|Success| Step3[Step 3: Charge Payment]
    
    Step3 -->|Failure Encountered| Rollback[Initiate Rollback]
    Rollback --> Comp2[Compensate Step 2: Release Stock]
    Comp2 --> Comp1[Compensate Step 1: Cancel Order]
    Comp1 --> Throw[Throw SagaException]

    Step3 -->|Success| Complete([Saga Completed Successfully])
```

---

### Step 1: Define a Saga Context (`SagaContextInterface`)

The context encapsulates the shared state passed between steps using private properties, typed getters/setters, and `JsonSerializable`:

```php
namespace App\Order\Saga;

use Lucasbmmn\Framework\Saga\SagaContextInterface;
use Override;

final class OrderSagaContext implements SagaContextInterface
{
    /**
     * @param list<array<string, mixed>> $items
     */
    public function __construct(
        private readonly int $userId,
        private readonly array $items,
        private readonly float $amount,
        private ?int $orderId = null,
        private ?string $paymentId = null,
    ) {}

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getOrderId(): ?int
    {
        return $this->orderId;
    }

    public function setOrderId(?int $orderId): void
    {
        $this->orderId = $orderId;
    }

    public function getPaymentId(): ?string
    {
        return $this->paymentId;
    }

    public function setPaymentId(?string $paymentId): void
    {
        $this->paymentId = $paymentId;
    }
}
```

---

### Step 2: Implement Saga Steps (`SagaStepInterface`)

Each step implements `execute()` to perform the forward action and `compensate()` to reverse it:

```php
namespace App\Order\Saga;

use App\Order\Repository\OrderRepository;
use Lucasbmmn\Framework\Saga\SagaContextInterface;
use Lucasbmmn\Framework\Saga\Step\SagaStepInterface;
use Override;

/**
 * @implements SagaStepInterface<OrderSagaContext>
 */
final readonly class CreateOrderStep implements SagaStepInterface
{
    public function __construct(
        private OrderRepository $orderRepo,
    ) {}

    /**
     * @param OrderSagaContext $context
     */
    #[Override]
    public function execute(SagaContextInterface $context): SagaContextInterface
    {
        $orderId = $this->orderRepo->createPendingOrder(
            userId: $context->getUserId(),
            amount: $context->getAmount()
        );
        $context->setOrderId($orderId);
        return $context;
    }

    /**
     * @param OrderSagaContext $context
     */
    #[Override]
    public function compensate(SagaContextInterface $context): SagaContextInterface
    {
        $orderId = $context->getOrderId();
        if ($orderId !== null) {
            $this->orderRepo->cancelOrder($orderId);
        }
        return $context;
    }
}
```

---

### Step 3: Execute the Saga with `SagaOrchestrator`

```php
namespace App\Order\Service;

use App\Order\Saga\CreateOrderStep;
use App\Order\Saga\OrderSagaContext;
use App\Order\Saga\ProcessPaymentStep;
use App\Order\Saga\ReserveInventoryStep;
use Lucasbmmn\Framework\Saga\SagaOrchestratorInterface;
use Lucasbmmn\Framework\Saga\Step\SagaStepFactoryInterface;

final readonly class CheckoutService
{
    public function __construct(
        private SagaOrchestratorInterface $sagaOrchestrator,
        private SagaStepFactoryInterface $stepFactory,
    ) {}

    public function checkout(int $userId, array $items, float $amount): OrderSagaContext
    {
        $context = new OrderSagaContext($userId, $items, $amount);

        // Instantiate steps via DI container step factory
        $steps = [
            $this->stepFactory->create(CreateOrderStep::class),
            $this->stepFactory->create(ReserveInventoryStep::class),
            $this->stepFactory->create(ProcessPaymentStep::class),
        ];

        // Executes sequentially; automatically compensates in reverse if any step fails
        /** @var OrderSagaContext $resultContext */
        $resultContext = $this->sagaOrchestrator->execute($steps, $context);

        return $resultContext;
    }
}
```

---

## 2. Post-Response Asynchronous Tasks

For operations like sending emails, processing webhooks, or generating PDFs that shouldn't delay the HTTP response to the client, the framework provides `BackgroundTaskRunnerInterface` and `PostResponseTaskProcessorInterface`.

### How It Works

1. The controller dispatches a callable closure using `BackgroundTaskRunnerInterface::dispatch()`.
2. The controller returns an immediate HTTP response (e.g., `202 Accepted` or `200 OK`).
3. `EmitterInterface::emit()` sends headers and body to the client and calls `fastcgi_finish_request()` (or flushes output buffers).
4. `PostResponseTaskProcessorInterface::process()` runs the queued callables in the background while the client has already received their response.

```mermaid
sequenceDiagram
    autonumber
    Client->>Controller: POST /api/register
    Controller->>BackgroundTaskRunner: dispatch(fn() => sendWelcomeEmail())
    Controller->>Client: 201 Created (immediate response)
    Emitter->>Client: Closes HTTP connection
    PostResponseProcessor->>BackgroundTaskRunner: runTasks()
    BackgroundTaskRunner-->>Mailer: Send email in background
```

### Example Usage

```php
namespace App\Controller;

use App\Service\MailerService;
use Lucasbmmn\Framework\Async\BackgroundTaskRunnerInterface;
use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Post;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterInterface;
use Lucasbmmn\Framework\Validation\RequestHydratorInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[Route('/api/reports')]
final readonly class ReportController extends BaseController
{
    public function __construct(
        ResponseFactoryInterface $responseFactory,
        RequestHydratorInterface $requestHydrator,
        ResponseFormatterInterface $responseFormatter,
        private BackgroundTaskRunnerInterface $backgroundTaskRunner,
        private MailerService $mailer,
    ) {
        parent::__construct($responseFactory, $requestHydrator, $responseFormatter);
    }

    #[Post('/generate')]
    public function generate(ServerRequestInterface $request): ResponseInterface
    {
        $email = 'user@example.com';

        // Dispatch heavy task to post-response queue
        $asyncJob = $this->backgroundTaskRunner->dispatch(function () use ($email) {
            // This runs AFTER the HTTP connection has closed
            $this->mailer->generateAndSendMonthlyReport($email);
        });

        // Client immediately receives HTTP 202 Accepted
        return $this->accepted([
            'status' => 'queued',
            'job_id' => $asyncJob->getJobId(),
        ]);
    }
}
```

---

## 3. Pagination Helpers

The framework includes standardized request parsing (`PageRequest`) and JSON response envelopes (`PagedResult`).

### Request Parsing

In a controller, call `$this->getPageRequest($request)`:

```php
#[Get('/api/articles')]
public function listArticles(ServerRequestInterface $request): ResponseInterface
{
    // Automatically handles ?page=2&limit=25 OR ?offset=25&limit=25
    $pageRequest = $this->getPageRequest($request, defaultLimit: 20, maxLimit: 100);

    $items = $this->articleRepo->fetchSlice($pageRequest->getOffset(), $pageRequest->getLimit());
    $totalCount = $this->articleRepo->countAll();

    $pagedResult = new PagedResult(
        items: $items,
        totalItems: $totalCount,
        pageRequest: $pageRequest
    );

    return $this->ok($pagedResult);
}
```

### JSON Response Schema

`PagedResult` serializes automatically to:

```json
{
  "items": [
    {"id": 1, "title": "First Article"},
    {"id": 2, "title": "Second Article"}
  ],
  "meta": {
    "total_items": 150,
    "page": 2,
    "offset": 20,
    "limit": 20,
    "total_pages": 8,
    "has_next_page": true,
    "has_previous_page": true
  }
}
```

---

## 4. Smarty View Rendering

The framework supports server-side HTML rendering via the [Smarty 5](https://www.smarty.net/) template engine.

### Rendering Templates in Controllers

Use `$this->render('template_name.tpl', $data)`:

```php
#[Get('/invoice/{id:\d+}')]
public function viewInvoice(ServerRequestInterface $request): ResponseInterface
{
    $invoiceId = (int) $request->getAttribute('id');
    $invoiceData = $this->invoiceService->getInvoice($invoiceId);

    return $this->render('invoices/invoice.tpl', [
        'invoice' => $invoiceData,
        'company' => 'Acme Corp',
    ]);
}
```

### Smarty Template Example (`templates/invoices/invoice.tpl`)

```smarty
<!DOCTYPE html>
<html>
<head>
    <title>Invoice #{$invoice.id}</title>
</head>
<body>
    <h1>Invoice for {$company}</h1>
    <p>Total: ${$invoice.total}</p>
</body>
</html>
```

---

## 5. Concurrency Control & Resource Locking (`LockInterface`)

In multi-process web environments, background jobs, and high-concurrency APIs, simultaneous requests modifying the same resource (e.g. account balances, inventory stock, sequence numbers, file writes) can cause race conditions.

The framework provides a blocking resource locking mechanism based on `LockInterface` with native OS-level file locking (`FlockLock`).

```mermaid
sequenceDiagram
    autonumber
    participant Client1 as Request 1 (Process A)
    participant Lock as FlockLock ("order_42")
    participant Client2 as Request 2 (Process B)

    Client1->>Lock: synchronize(callback)
    Note over Lock: 1. Acquired OS lock (flock LOCK_EX)
    Note over Client1: Executes critical section (deducts balance)

    Client2->>Lock: synchronize(callback)
    Note over Client2: 2. Waits at OS kernel level...

    Client1->>Lock: 3. Critical section done
    Note over Lock: Lock automatically released (finally)

    Note over Lock: 4. Lock transferred to Process B
    Note over Client2: Executes critical section with updated state
    Client2->>Lock: 5. Critical section done (released)
```

---

### The `LockInterface` Contract

The lock interface centers around the `synchronize(callable $callback)` method, guaranteeing mutual exclusion and automatic release:

```php
namespace Lucasbmmn\Framework\Infrastructure\Lock;

interface LockInterface
{
    /**
     * Executes a callback exclusively under this lock, blocking until acquired
     * and guaranteeing release in a finally block.
     *
     * @template T
     * @param callable(): T $callback
     * @return T The return value of the callback
     */
    public function synchronize(callable $callback): mixed;

    /**
     * Blocks until the lock is acquired.
     */
    public function acquire(): void;

    /**
     * Releases the lock.
     */
    public function release(): void;

    /**
     * Checks if the lock is currently held by this instance.
     */
    public function isAcquired(): bool;

    /**
     * Returns the resource identifier.
     */
    public function getResource(): string;
}
```

---

### Using `LockFactoryInterface` in Services

Inject `Lucasbmmn\Framework\Infrastructure\Lock\LockFactoryInterface` into any service to create locks dynamically for given resource keys:

```php
namespace App\Service;

use Lucasbmmn\Framework\Infrastructure\Lock\LockFactoryInterface;

final readonly class InventoryService
{
    public function __construct(
        private LockFactoryInterface $lockFactory,
        private ProductRepository $productRepo,
    ) {}

    public function reserveStock(int $productId, int $quantity): bool
    {
        // 1. Create a lock specific to this product
        $lock = $this->lockFactory->createLock("product_stock_{$productId}");

        // 2. Safely execute under mutual exclusion
        return $lock->synchronize(function () use ($productId, $quantity) {
            $currentStock = $this->productRepo->getStock($productId);

            if ($currentStock < $quantity) {
                return false;
            }

            $this->productRepo->decrementStock($productId, $quantity);
            return true;
        });
    }
}
```

---

### Lock Configuration

In `config/config.php`:

```php
'lock' => [
    'flock' => [
        'directory'    => $env->getPath('LOCK_PATH', 'var/lock'),
        'auto_release' => $env->getBool('LOCK_AUTO_RELEASE', true),
    ],
],
```

The configuration is automatically hydrated into `FlockLockProperties` (`#[Property('lock.flock')]`).

---

### Lock File Retention & Safety

* **Safe Filename Sanitization**: Lock resource keys (e.g. `user:123:checkout`) are sanitized and hashed into cross-platform safe filenames (e.g. `var/lock/lock_user_123_checkout_a1b2c3d4.lock`).
* **Inode Safety**: Lock files remain on disk in `var/lock/` after release to avoid file descriptor race conditions where concurrent processes lock separate inodes.
* **Auto-Release Safeguard**: If a process crashes or exits unexpectedly, the operating system kernel and `FlockLock::__destruct()` automatically release all held locks.

