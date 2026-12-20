# HTTP Client & External Integrations

The framework provides an HTTP client abstraction layer built on top of [Guzzle](https://docs.guzzlephp.org/) and PSR-18, featuring automatic URL parameter interpolation, JSON request/response serialization, exponential backoff retries, request duration logging, and standardized upstream error handling.

---

## Architecture Overview

```mermaid
flowchart LR
    Service[Integration Service] --> Subclass["Custom Client<br/>(extends AbstractHttpClient)"]
    Subclass --> Methods["getJson() / postJson() / ..."]
    Methods --> Client["PSR-18 Client<br/>(Psr\Http\Client\ClientInterface)"]
    Client --> Stack[HandlerStack]
    Stack --> RetryMid[Retry Middleware with<br/>Exponential Backoff]
    Stack --> HTTP[External API / Microservice]
```

---

## The `AbstractHttpClient` Base Class

To integrate with external REST APIs or microservices, create a client class that extends `Lucasbmmn\Framework\Infrastructure\Http\AbstractHttpClient`.

### Built-in Helper Methods

| Method                                                                                                           | HTTP Method | Description                                                                         |
|------------------------------------------------------------------------------------------------------------------|-------------|-------------------------------------------------------------------------------------|
| `getJson(string $url, array $pathParams = [], array $queryParams = [], array $options = [])`                     | `GET`       | Fetches JSON from the interpolated URL and returns decoded associative array.       |
| `postJson(string $url, array $data = [], array $pathParams = [], array $queryParams = [], array $options = [])`  | `POST`      | Sends a JSON payload and returns decoded JSON response.                             |
| `putJson(string $url, array $data = [], array $pathParams = [], array $queryParams = [], array $options = [])`   | `PUT`       | Sends a full update JSON payload.                                                   |
| `patchJson(string $url, array $data = [], array $pathParams = [], array $queryParams = [], array $options = [])` | `PATCH`     | Sends a partial update JSON payload.                                                |
| `deleteJson(string $url, array $pathParams = [], array $queryParams = [], array $options = [])`                  | `DELETE`    | Executes a DELETE request and returns decoded JSON response.                        |
| `buildUrl(string $urlTemplate, array $pathParams = [], array $queryParams = [])`                                 | -           | Interpolates `{param}` placeholders in the URL and appends formatted query strings. |

---

## Example: Creating an External Integration Client

Below is an example of creating a Stripe or Payment Gateway client by extending `AbstractHttpClient`:

```php
namespace App\Payment\Infrastructure;

use Lucasbmmn\Framework\Infrastructure\Http\AbstractHttpClient;

final readonly class StripeHttpClient extends AbstractHttpClient
{
    /**
     * @param string $customerId
     * @param float $amount
     * @param string $currency
     * @return array<string, mixed>
     */
    public function createPaymentIntent(string $customerId, float $amount, string $currency = 'eur'): array
    {
        return $this->postJson(
            url: 'https://api.stripe.com/v1/payment_intents',
            data: [
                'customer' => $customerId,
                'amount'   => (int) ($amount * 100), // convert to cents
                'currency' => $currency,
            ]
        );
    }

    /**
     * Demonstrates URL path interpolation and query parameters:
     * https://api.stripe.com/v1/customers/cus_12345/charges?limit=10
     */
    public function getCustomerCharges(string $customerId, int $limit = 10): array
    {
        return $this->getJson(
            url: 'https://api.stripe.com/v1/customers/{customerId}/charges',
            pathParams: ['customerId' => $customerId],
            queryParams: ['limit' => $limit]
        );
    }
}
```

---

## Error Handling & `HttpClientException`

When an external API call fails (HTTP 4xx/5xx status codes, timeouts, or network unreachable), `AbstractHttpClient` automatically:
1. Logs an `error` or `warning` entry with the failed method, URL, status code, and execution duration.
2. Wraps the underlying Guzzle exception in an [`HttpClientException`](../src/Infrastructure/Http/Exception/HttpClientException.php), which implements [`BadGatewayExceptionInterface`](../src/Exception/BadGatewayExceptionInterface.php) (mapped to HTTP 502 Bad Gateway and error code `UPSTREAM_HTTP_ERROR` by default via [`ExceptionHandlerRegistry`](../src/Presentation/Exception/ExceptionHandlerRegistry.php)).

This ensures your application's `ErrorHandlerMiddleware` catches the failure cleanly and returns a standardized HTTP 502 Bad Gateway response to clients rather than crashing.

---

## Creating Custom Clients

To configure specific API clients for third-party services:

### 1. Define a Property Class

```php
namespace App\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

#[Property('services.stripe')]
final readonly class StripeProperties
{
    public function __construct(
        private string $secretKey = '',
        private string $baseUri = 'https://api.stripe.com',
        private int $timeout = 15,
    ) {}

    public function getSecretKey(): string
    {
        return $this->secretKey;
    }

    public function getBaseUri(): string
    {
        return $this->baseUri;
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }
}
```

### 2. Register Client in Container (`container.php`)

```php
use App\Payment\Infrastructure\StripeHttpClient;
use App\Property\StripeProperties;
use GuzzleHttp\Client;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

return [
    StripeHttpClient::class => function (ContainerInterface $c) {
        /** @var StripeProperties $stripeProps */
        $stripeProps = $c->get(StripeProperties::class);

        $client = new Client([
            'base_uri' => $stripeProps->getBaseUri(),
            'timeout'  => $stripeProps->getTimeout(),
            'headers'  => [
                'Authorization' => 'Bearer ' . $stripeProps->getSecretKey(),
            ],
        ]);

        return new StripeHttpClient($client, $c->get(LoggerInterface::class));
    },
];
```

---

## Default Framework Client & Automatic Retries

The framework registers `GuzzleHttp\HandlerStack`, a default `GuzzleHttp\ClientInterface`, and `Psr\Http\Client\ClientInterface` in the container configured from `HttpClientProperties`:
* `timeout`: Configurable request timeout in seconds (defaults to 10s).
* `enable_retry`: When enabled, Guzzle pushes an exponential backoff retry middleware that retries server errors (HTTP 5xx) and connection timeouts.
* `max_retries`: Maximum number of retry attempts (defaults to 3).
* `retry_delay_ms`: Base delay in milliseconds for exponential backoff (defaults to 1000ms).

You can also override `GuzzleHttp\HandlerStack::class` in your container definitions (e.g. for mock handlers in testing or custom Guzzle middleware).
