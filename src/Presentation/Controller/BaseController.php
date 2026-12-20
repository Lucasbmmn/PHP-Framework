<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Controller;

use Lucasbmmn\Framework\Pagination\PageRequest;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterInterface;
use Lucasbmmn\Framework\Validation\Exception\ValidationException;
use Lucasbmmn\Framework\Validation\RequestHydratorInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Base abstract controller providing HTTP response helpers, content negotiation, DTO hydration, and pagination parsing.
 */
abstract readonly class BaseController
{
    /**
     * @param ResponseFactoryInterface   $responseFactory   PSR-17 response factory.
     * @param RequestHydratorInterface   $requestHydrator   Request DTO hydrator and validator.
     * @param ResponseFormatterInterface $responseFormatter Formatter transforming data to PSR-7 responses.
     */
    public function __construct(
        protected ResponseFactoryInterface $responseFactory,
        protected RequestHydratorInterface $requestHydrator,
        protected ResponseFormatterInterface $responseFormatter,
    ) {}

    /**
     * Formats data using a registered response strategy with headers and status code.
     *
     * @param mixed                 $data    Response payload or view variables.
     * @param string                $format  Response format identifier (e.g., 'json', 'html').
     * @param HttpStatus            $status  HTTP status enum.
     * @param array<string, string> $headers Additional HTTP response headers.
     * @param array<string, mixed>  $options Strategy-specific formatting options.
     */
    final protected function respond(
        mixed $data = null,
        string $format = 'json',
        HttpStatus $status = HttpStatus::OK,
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        $response = $this->responseFormatter->format($data, $format, $status, $options);

        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    /**
     * Hydrates request data into a typed DTO and validates its constraint attributes.
     *
     * @template T of object
     *
     * @param ServerRequestInterface $request  Incoming HTTP request.
     * @param class-string<T>        $dtoClass Target DTO class name.
     *
     * @return T Hydrated and validated DTO instance.
     *
     * @throws ValidationException If validation fails.
     */
    final protected function validateRequest(
        ServerRequestInterface $request,
        string $dtoClass,
    ): object {
        return $this->requestHydrator->hydrateAndValidate($request, $dtoClass);
    }

    /**
     * Creates a JSON HTTP response.
     *
     * @param mixed                 $data    Data payload to serialize as JSON.
     * @param HttpStatus            $status  HTTP status enum (default OK).
     * @param array<string, string> $headers Additional HTTP response headers.
     * @param array<string, mixed>  $options Options passed to the JSON formatter.
     */
    final protected function json(
        mixed $data,
        HttpStatus $status = HttpStatus::OK,
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($data, 'json', $status, $headers, $options);
    }

    /**
     * Creates an HTML HTTP response.
     *
     * @param mixed                 $html    Raw HTML content or renderable string.
     * @param HttpStatus            $status  HTTP status enum (default OK).
     * @param array<string, string> $headers Additional HTTP response headers.
     * @param array<string, mixed>  $options Options passed to the HTML formatter.
     */
    final protected function html(
        mixed $html,
        HttpStatus $status = HttpStatus::OK,
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($html, 'html', $status, $headers, $options);
    }

    /**
     * Creates an HTTP redirect response.
     *
     * @param string     $url    Target redirection URL.
     * @param HttpStatus $status HTTP redirect status enum (default FOUND).
     */
    final protected function redirect(
        string $url,
        HttpStatus $status = HttpStatus::FOUND,
    ): ResponseInterface {
        return $this->responseFactory->createResponse($status->value)
            ->withHeader('Location', $url);
    }

    /**
     * Renders a view template through a configured view engine and wraps it in an HTML response.
     *
     * @param string                $template Template name or path.
     * @param mixed                 $data     Variables passed to the template.
     * @param HttpStatus            $status   HTTP status enum (default OK).
     * @param string|null           $engine   View engine identifier (e.g. 'smarty'), or null for default.
     * @param array<string, string> $headers  Additional HTTP response headers.
     * @param array<string, mixed>  $options  Additional formatting options.
     */
    final protected function render(
        string $template,
        mixed $data = null,
        HttpStatus $status = HttpStatus::OK,
        ?string $engine = null,
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        $options['template'] = $template;
        if ($engine !== null) {
            $options['engine'] = $engine;
        }

        return $this->respond($data, 'html', $status, $headers, $options);
    }

    /**
     * Extracts and validates pagination parameters (page, offset, limit) from query parameters.
     *
     * @param ServerRequestInterface $request      Incoming server request.
     * @param int                    $defaultLimit Default limit if unspecified or invalid.
     * @param int                    $maxLimit     Upper bound cap for limit to prevent unbounded database queries.
     *
     * @return PageRequest Calculated pagination parameters.
     */
    final protected function getPageRequest(
        ServerRequestInterface $request,
        int $defaultLimit = 10,
        int $maxLimit = 100,
    ): PageRequest {
        $queryParams = $request->getQueryParams();

        $rawLimit = filter_var($queryParams['limit'] ?? $queryParams['per_page'] ?? $defaultLimit, FILTER_VALIDATE_INT);
        $limit = ($rawLimit !== false && $rawLimit > 0) ? min($rawLimit, $maxLimit) : $defaultLimit;

        $rawOffset = filter_var($queryParams['offset'] ?? null, FILTER_VALIDATE_INT);
        $rawPage = filter_var($queryParams['page'] ?? null, FILTER_VALIDATE_INT);

        if ($rawOffset !== false) {
            $offset = max(0, $rawOffset);
            $page = (int) floor($offset / $limit) + 1;
        } elseif ($rawPage !== false) {
            $page = max(1, $rawPage);
            $offset = ($page - 1) * $limit;
        } else {
            $page = 1;
            $offset = 0;
        }

        return new PageRequest(
            page: $page,
            offset: $offset,
            limit: $limit,
        );
    }

    /**
     * Returns an HTTP 200 OK response.
     *
     * @param mixed                 $body    Response payload.
     * @param string                $format  Response format strategy name.
     * @param array<string, string> $headers Additional headers.
     * @param array<string, mixed>  $options Format strategy options.
     */
    final protected function ok(
        mixed $body = null,
        string $format = 'json',
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($body, $format, HttpStatus::OK, $headers, $options);
    }

    /**
     * Returns an HTTP 201 Created response.
     *
     * @param mixed                 $body    Created entity payload.
     * @param string                $format  Response format strategy name.
     * @param array<string, string> $headers Additional headers.
     * @param array<string, mixed>  $options Format strategy options.
     */
    final protected function created(
        mixed $body = null,
        string $format = 'json',
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($body, $format, HttpStatus::CREATED, $headers, $options);
    }

    /**
     * Returns an HTTP 202 Accepted response.
     *
     * @param mixed                 $body    Accepted task payload.
     * @param string                $format  Response format strategy name.
     * @param array<string, string> $headers Additional headers.
     * @param array<string, mixed>  $options Format strategy options.
     */
    final protected function accepted(
        mixed $body = null,
        string $format = 'json',
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($body, $format, HttpStatus::ACCEPTED, $headers, $options);
    }

    /**
     * Returns an HTTP 204 No Content response with an empty body.
     */
    final protected function noContent(): ResponseInterface
    {
        return $this->responseFactory->createResponse(HttpStatus::NO_CONTENT->value);
    }

    /**
     * Returns an HTTP 400 Bad Request response.
     *
     * @param mixed                 $body    Error payload.
     * @param string                $format  Response format strategy name.
     * @param array<string, string> $headers Additional headers.
     * @param array<string, mixed>  $options Format strategy options.
     */
    final protected function badRequest(
        mixed $body = null,
        string $format = 'json',
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($body, $format, HttpStatus::BAD_REQUEST, $headers, $options);
    }

    /**
     * Returns an HTTP 401 Unauthorized response.
     *
     * @param mixed                 $body    Error payload.
     * @param string                $format  Response format strategy name.
     * @param array<string, string> $headers Additional headers.
     * @param array<string, mixed>  $options Format strategy options.
     */
    final protected function unauthorized(
        mixed $body = null,
        string $format = 'json',
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($body, $format, HttpStatus::UNAUTHORIZED, $headers, $options);
    }

    /**
     * Returns an HTTP 403 Forbidden response.
     *
     * @param mixed                 $body    Error payload.
     * @param string                $format  Response format strategy name.
     * @param array<string, string> $headers Additional headers.
     * @param array<string, mixed>  $options Format strategy options.
     */
    final protected function forbidden(
        mixed $body = null,
        string $format = 'json',
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($body, $format, HttpStatus::FORBIDDEN, $headers, $options);
    }

    /**
     * Returns an HTTP 404 Not Found response.
     *
     * @param mixed                 $body    Error payload.
     * @param string                $format  Response format strategy name.
     * @param array<string, string> $headers Additional headers.
     * @param array<string, mixed>  $options Format strategy options.
     */
    final protected function notFound(
        mixed $body = null,
        string $format = 'json',
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($body, $format, HttpStatus::NOT_FOUND, $headers, $options);
    }

    /**
     * Returns an HTTP 409 Conflict response.
     *
     * @param mixed                 $body    Error payload.
     * @param string                $format  Response format strategy name.
     * @param array<string, string> $headers Additional headers.
     * @param array<string, mixed>  $options Format strategy options.
     */
    final protected function conflict(
        mixed $body = null,
        string $format = 'json',
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($body, $format, HttpStatus::CONFLICT, $headers, $options);
    }

    /**
     * Returns an HTTP 422 Unprocessable Content response.
     *
     * @param mixed                 $body    Error payload (e.g. validation errors).
     * @param string                $format  Response format strategy name.
     * @param array<string, string> $headers Additional headers.
     * @param array<string, mixed>  $options Format strategy options.
     */
    final protected function unprocessableContent(
        mixed $body = null,
        string $format = 'json',
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($body, $format, HttpStatus::UNPROCESSABLE_ENTITY, $headers, $options);
    }
}
