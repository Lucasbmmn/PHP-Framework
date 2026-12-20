<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use DateTimeImmutable;
use DateTimeInterface;
use GuzzleHttp\Psr7\Response;
use Lucasbmmn\Framework\Application\Property\AppProperties;
use Lucasbmmn\Framework\Presentation\Dto\ErrorResponseDto;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistryInterface;
use Lucasbmmn\Framework\Presentation\Exception\HttpExceptionInterface;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterInterface;
use Lucasbmmn\Framework\Presentation\View\Property\ViewProperties;
use Override;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Central error-handling middleware that intercepts unhandled exceptions in the HTTP pipeline.
 *
 * Catches all throwables, maps domain, infrastructure, and HTTP exceptions into standardized ErrorResponseDto objects,
 * logs appropriately based on severity, and renders formatted responses (JSON or HTML) according to Accept headers.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc7807 RFC 7807: Problem Details for HTTP APIs.
 * @see https://datatracker.ietf.org/doc/html/rfc9457 RFC 9457: Problem Details for HTTP APIs.
 */
final readonly class ErrorHandlerMiddleware implements MiddlewareInterface
{
    /**
     * @param ResponseFormatterInterface        $responseFormatter        Formatter used to serialize error DTOs.
     * @param AppProperties                     $appProperties            Application configuration properties for debug settings.
     * @param LoggerInterface                   $logger                   Logger for recording caught exceptions.
     * @param ClockInterface                    $clock                    Clock instance for error timestamps.
     * @param ViewProperties                    $viewProperties           View configuration for error templates.
     * @param ExceptionHandlerRegistryInterface $exceptionHandlerRegistry Registry for mapping exceptions to HTTP responses.
     * @param ResponseFactoryInterface|null     $responseFactory          Optional PSR-17 response factory for disaster fallback.
     */
    public function __construct(
        private ResponseFormatterInterface $responseFormatter,
        private AppProperties $appProperties,
        private LoggerInterface $logger,
        private ClockInterface $clock,
        private ViewProperties $viewProperties,
        private ExceptionHandlerRegistryInterface $exceptionHandlerRegistry,
        private ?ResponseFactoryInterface $responseFactory = null,
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (Throwable $e) {
            try {
                $requestId = $this->resolveRequestId($request);
                $path = $request->getUri()->getPath();
                $timestamp = $this->clock->now();

                $dto = $this->resolveExceptionDetails($e, $timestamp, $requestId, $path);
                if ($dto !== null) {
                    return $this->handleKnownError($request, $e, $dto);
                }

                $this->logger->critical('Uncaught exception in HTTP pipeline', [
                    'status_code' => HttpStatus::INTERNAL_SERVER_ERROR->value,
                    'path' => $path,
                    'method' => $request->getMethod(),
                    'exception' => $e,
                ]);

                $message = $this->resolveMessage($e, HttpStatus::INTERNAL_SERVER_ERROR);

                $dto = new ErrorResponseDto(
                    status: HttpStatus::INTERNAL_SERVER_ERROR,
                    message: $message,
                    requestId: $requestId,
                    path: $path,
                    timestamp: $timestamp,
                );

                return $this->errorResponse($request, $dto);
            } catch (Throwable $internalError) {
                try {
                    $this->logger->critical('Fatal error in ErrorHandlerMiddleware while processing exception', [
                        'exception' => $internalError,
                    ]);
                } catch (Throwable) {
                    // Ignore logger failure in ultimate disaster scenario
                }

                return $this->fallbackPlainJsonResponse(
                    new ErrorResponseDto(
                        status: HttpStatus::INTERNAL_SERVER_ERROR,
                        message: 'An unexpected error occurred.',
                        timestamp: new DateTimeImmutable(),
                    ),
                    HttpStatus::INTERNAL_SERVER_ERROR,
                );
            }
        }
    }

    /**
     * Resolves error response DTO details from a throwable if it is a known HTTP exception or mapped exception.
     *
     * @param Throwable         $e         Caught exception.
     * @param DateTimeImmutable $timestamp Error occurrence timestamp.
     * @param string|null       $requestId Unique request identifier.
     * @param string|null       $path      Request URI path.
     *
     * @return ErrorResponseDto|null Formatted error DTO, or null if unhandled.
     */
    private function resolveExceptionDetails(
        Throwable $e,
        DateTimeImmutable $timestamp,
        ?string $requestId = null,
        ?string $path = null,
    ): ?ErrorResponseDto {
        if ($e instanceof HttpExceptionInterface) {
            return new ErrorResponseDto(
                status: $e->getStatus(),
                message: $this->resolveMessage($e, $e->getStatus()),
                code: $e->getErrorCode(),
                violations: null,
                requestId: $requestId,
                path: $path,
                timestamp: $timestamp,
            );
        }

        $mapping = $this->exceptionHandlerRegistry->resolve($e);
        if ($mapping !== null) {
            return new ErrorResponseDto(
                status: $mapping->getStatus(),
                message: $this->resolveMessage($e, $mapping->getStatus()),
                code: $mapping->getErrorCode(),
                violations: $mapping->getViolations(),
                requestId: $requestId,
                path: $path,
                timestamp: $timestamp,
            );
        }

        return null;
    }

    /**
     * Resolves the request correlation ID from request attributes or headers.
     *
     * @param ServerRequestInterface $request Server request instance.
     *
     * @return string|null Resolved request ID or null if absent.
     */
    private function resolveRequestId(ServerRequestInterface $request): ?string
    {
        $requestId = $request->getAttribute('request_id');
        if (is_string($requestId) && $requestId !== '') {
            return $requestId;
        }

        $header = $request->getHeaderLine('X-Request-ID');

        return $header !== '' ? $header : null;
    }

    /**
     * Logs and formats responses for recognized HTTP/domain exceptions.
     *
     * @param ServerRequestInterface $request Server request instance.
     * @param Throwable              $e       Caught exception.
     * @param ErrorResponseDto       $dto     Populated error response DTO.
     *
     * @return ResponseInterface Formatted error response.
     */
    private function handleKnownError(
        ServerRequestInterface $request,
        Throwable $e,
        ErrorResponseDto $dto,
    ): ResponseInterface {
        $status = $dto->getStatus();

        if ($status->isServerError()) {
            $logContext = [
                'status_code' => $status->value,
                'error' => $dto->getError(),
                'error_code' => $dto->getCode(),
                'path' => $request->getUri()->getPath(),
                'method' => $request->getMethod(),
                'exception' => $e,
            ];

            if ($dto->getViolations() !== null) {
                $logContext['violations'] = $dto->getViolations();
            }

            $this->logger->error('Server exception caught in pipeline', $logContext);
        }

        return $this->errorResponse($request, $dto);
    }

    /**
     * Resolves the user-facing error message based on environment debug mode and HTTP status code.
     *
     * @param Throwable  $e      Caught exception.
     * @param HttpStatus $status HTTP status enum.
     *
     * @return string Sanitized or detailed exception message.
     */
    private function resolveMessage(Throwable $e, HttpStatus $status): string
    {
        if ($this->appProperties->isDebug()) {
            return "{$e->getMessage()} in {$e->getFile()}:{$e->getLine()}";
        }

        return $status->isServerError()
            ? 'An unexpected error occurred.'
            : $e->getMessage();
    }

    /**
     * Generates a formatted error response in the negotiated format with fallback to JSON.
     *
     * @param ServerRequestInterface $request Server request instance.
     * @param ErrorResponseDto       $dto     Populated error response DTO.
     *
     * @return ResponseInterface Formatted error response.
     */
    private function errorResponse(
        ServerRequestInterface $request,
        ErrorResponseDto $dto,
    ): ResponseInterface {
        $format = $this->resolveFormat($request);
        $status = $dto->getStatus();

        $template = $this->viewProperties->getErrorTemplate($status);
        $options = $this->isHtmlFormat($format) ? ['template' => $template] : [];

        try {
            return $this->responseFormatter->format($dto, $format, $status, $options);
        } catch (Throwable $formatterException) {
            if ($format !== 'json' && $format !== 'application/json') {
                $this->logger->warning('Failed to format error response as requested format, falling back to JSON', [
                    'format' => $format,
                    'error' => $formatterException->getMessage(),
                ]);

                try {
                    return $this->responseFormatter->format($dto, 'json', $status, []);
                } catch (Throwable $jsonException) {
                    $this->logger->critical('Failed to format error response with fallback JSON formatter', [
                        'exception' => $jsonException,
                    ]);

                    return $this->fallbackPlainJsonResponse($dto, $status);
                }
            }

            $this->logger->critical('Failed to format error response with JSON formatter', [
                'exception' => $formatterException,
            ]);

            return $this->fallbackPlainJsonResponse($dto, $status);
        }
    }

    /**
     * Generates a minimal, fail-safe plain JSON response when formatters throw an unrecoverable exception.
     *
     * @param ErrorResponseDto $dto    Populated error response DTO.
     * @param HttpStatus       $status Target HTTP status enum.
     *
     * @return ResponseInterface Safe plain JSON HTTP response.
     */
    private function fallbackPlainJsonResponse(
        ErrorResponseDto $dto,
        HttpStatus $status,
    ): ResponseInterface {
        $payload = [
            'status' => $status->value,
            'error' => $dto->getError(),
            'message' => $dto->getMessage(),
        ];

        if ($dto->getCode() !== null) {
            $payload['code'] = $dto->getCode();
        }
        if ($dto->getViolations() !== null) {
            $payload['violations'] = $dto->getViolations();
        }
        if ($dto->getRequestId() !== null) {
            $payload['request_id'] = $dto->getRequestId();
        }
        if ($dto->getPath() !== null) {
            $payload['path'] = $dto->getPath();
        }
        $payload['timestamp'] = $dto->getTimestamp()->format(DateTimeInterface::ATOM);

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $json = sprintf(
                '{"status":%d,"error":"%s","message":"An unexpected error occurred."}',
                $status->value,
                $status->phrase(),
            );
        }

        if ($this->responseFactory !== null) {
            $response = $this->responseFactory->createResponse($status->value)
                ->withHeader('Content-Type', 'application/json');
            $response->getBody()->write($json);

            return $response;
        }

        return new Response(
            status: $status->value,
            headers: ['Content-Type' => 'application/json'],
            body: $json,
        );
    }

    /**
     * Determines response format by negotiating request Accept header against registered formatters.
     *
     * @param ServerRequestInterface $request Server request instance.
     *
     * @return string Negotiated format or MIME type, falling back to 'json'.
     */
    private function resolveFormat(ServerRequestInterface $request): string
    {
        $acceptHeader = $request->getHeaderLine('Accept');
        if ($acceptHeader !== '') {
            foreach (explode(',', $acceptHeader) as $candidate) {
                $mime = strtolower(trim(explode(';', $candidate, 2)[0]));
                if ($mime !== '' && $mime !== '*/*' && $this->responseFormatter->supports($mime)) {
                    return $mime;
                }
            }
        }

        return 'json';
    }

    /**
     * Checks if the format corresponds to an HTML response requiring template options.
     *
     * @param string $format Format identifier or MIME type.
     *
     * @return bool True if HTML-compatible.
     */
    private function isHtmlFormat(string $format): bool
    {
        return in_array($format, ['html', 'htm', 'text/html', 'application/xhtml+xml'], true);
    }
}
