<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Http;

use JsonException;
use Lucasbmmn\Framework\Infrastructure\Http\Exception\HttpClientException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Log\LoggerInterface;
use Stringable;
use Throwable;

/**
 * Base HTTP client providing URL parameter interpolation, JSON decoding, structured logging, and error handling.
 */
abstract readonly class AbstractHttpClient
{
    /**
     * @param ClientInterface         $httpClient     PSR-18 HTTP client instance.
     * @param LoggerInterface         $logger         PSR-3 logger instance.
     * @param RequestFactoryInterface $requestFactory PSR-17 HTTP request factory.
     * @param StreamFactoryInterface  $streamFactory  PSR-17 HTTP stream factory.
     * @param UriFactoryInterface     $uriFactory     PSR-17 HTTP URI factory.
     */
    public function __construct(
        private ClientInterface $httpClient,
        private LoggerInterface $logger,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
        private UriFactoryInterface $uriFactory,
    ) {}

    /**
     * Dispatches an HTTP request, logs lifecycle events, and parses JSON responses.
     *
     * @param string                                                                             $method      HTTP request method (GET, POST, etc.).
     * @param string                                                                             $url         Target URL or template path.
     * @param array<string, bool|float|int|string>                                               $pathParams  Path variables to interpolate into {key} placeholders.
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams Query parameters to append to the URL.
     * @param array<string, mixed>                                                               $options     Request options (headers, json, body, version, etc.).
     *
     * @return array<string, mixed> Decoded JSON response payload.
     *
     * @throws HttpClientException If the request fails due to network error, client error, or server error.
     */
    protected function requestJson(
        string $method,
        string $url,
        array $pathParams = [],
        array $queryParams = [],
        array $options = [],
    ): array {
        $response = $this->request($method, $url, $pathParams, $queryParams, $options);

        return $this->decodeJson((string) $response->getBody(), $method, $url);
    }

    /**
     * Dispatches an HTTP request, logs lifecycle events, and returns the raw PSR-7 response.
     *
     * @param string                                                                             $method      HTTP request method (GET, POST, etc.).
     * @param string                                                                             $url         Target URL or template path.
     * @param array<string, bool|float|int|string>                                               $pathParams  Path variables to interpolate into {key} placeholders.
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams Query parameters to append to the URL.
     * @param array<string, mixed>                                                               $options     Request options (headers, json, body, version, etc.).
     *
     * @return ResponseInterface Raw PSR-7 HTTP response.
     *
     * @throws HttpClientException If the request fails due to network error, client error, or server error.
     */
    protected function request(
        string $method,
        string $url,
        array $pathParams = [],
        array $queryParams = [],
        array $options = [],
    ): ResponseInterface {
        $request = $this->createRequest($method, $url, $pathParams, $queryParams, $options);
        $finalUrl = (string) $request->getUri();

        $this->logger->debug('Executing HTTP request', [
            'method' => $method,
            'url' => $finalUrl,
        ]);

        $startTime = microtime(true);

        try {
            $response = $this->httpClient->sendRequest($request);
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            $statusCode = $response->getStatusCode();

            $httpErrors = $options['http_errors'] ?? true;
            if ($httpErrors !== false && $statusCode >= 400) {
                $this->handleHttpError(
                    method: $method,
                    url: $finalUrl,
                    statusCode: $statusCode,
                    body: (string) $response->getBody(),
                    durationMs: $durationMs,
                );
            }

            $this->logger->debug('Completed HTTP request', [
                'method' => $method,
                'url' => $finalUrl,
                'status_code' => $statusCode,
                'duration_ms' => $durationMs,
            ]);

            return $response;
        } catch (ClientExceptionInterface $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            if (method_exists($e, 'getResponse') && $e->getResponse() instanceof ResponseInterface) {
                $response = $e->getResponse();
                $this->handleHttpError(
                    method: $method,
                    url: $finalUrl,
                    statusCode: $response->getStatusCode(),
                    body: (string) $response->getBody(),
                    durationMs: $durationMs,
                    previous: $e,
                );
            }

            $this->logger->error('HTTP request failed with transport exception', [
                'method' => $method,
                'url' => $finalUrl,
                'duration_ms' => $durationMs,
                'exception' => $e,
            ]);

            throw new HttpClientException(
                message: "HTTP $method request failed for URL $finalUrl: {$e->getMessage()}",
                method: $method,
                url: $finalUrl,
                previous: $e,
            );
        }
    }

    /**
     * Creates a PSR-7 RequestInterface configured with interpolated URI, headers, and body.
     *
     * @param string                                                                             $method      HTTP request method.
     * @param string                                                                             $url         Target URL or template path.
     * @param array<string, bool|float|int|string>                                               $pathParams  Path variables to interpolate into {key} placeholders.
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams Query parameters to append to the URL.
     * @param array<string, mixed>                                                               $options     Request options (headers, json, body, version, etc.).
     *
     * @return RequestInterface Fully configured PSR-7 request.
     *
     * @throws HttpClientException If JSON encoding fails for a payload option.
     */
    protected function createRequest(
        string $method,
        string $url,
        array $pathParams = [],
        array $queryParams = [],
        array $options = [],
    ): RequestInterface {
        $finalUrl = $this->buildUrl($url, $pathParams, $queryParams);
        $uri = $this->uriFactory->createUri($finalUrl);
        $request = $this->requestFactory->createRequest($method, $uri);

        if (isset($options['version']) && is_string($options['version'])) {
            $request = $request->withProtocolVersion($options['version']);
        }

        if (isset($options['headers']) && is_array($options['headers'])) {
            foreach ($options['headers'] as $name => $value) {
                if (is_string($value) || is_array($value)) {
                    /** @var list<string>|string $value */
                    $request = $request->withHeader((string) $name, $value);
                }
            }
        }

        if (isset($options['json'])) {
            try {
                $json = json_encode($options['json'], JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                throw new HttpClientException(
                    message: "Failed to encode JSON payload for $method request to $finalUrl: {$e->getMessage()}",
                    method: $method,
                    url: $finalUrl,
                    previous: $e,
                );
            }

            if (!$request->hasHeader('Content-Type')) {
                $request = $request->withHeader('Content-Type', 'application/json');
            }
            $request = $request->withBody($this->streamFactory->createStream($json));
        } elseif (isset($options['body'])) {
            $body = $options['body'];
            if (!$body instanceof StreamInterface) {
                $bodyString = is_string($body) || is_numeric($body) || $body instanceof Stringable ? (string) $body : '';
                $body = $this->streamFactory->createStream($bodyString);
            }
            $request = $request->withBody($body);
        }

        return $request;
    }

    /**
     * Interpolates path parameters (e.g. /users/{id}) and appends query parameters to form the final request URL.
     *
     * @param string                                                                             $urlTemplate URL template containing optional {param} placeholders.
     * @param array<string, bool|float|int|string>                                               $pathParams  Path variables to interpolate.
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams Query parameters to append.
     *
     * @return string Fully assembled URL.
     */
    protected function buildUrl(
        string $urlTemplate,
        array $pathParams = [],
        array $queryParams = [],
    ): string {
        $url = $urlTemplate;
        foreach ($pathParams as $key => $value) {
            $stringValue = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
            $url = str_replace("{{$key}}", urlencode($stringValue), $url);
        }

        if ($queryParams !== []) {
            $queryString = http_build_query($queryParams);
            $url .= (str_contains($url, '?') ? '&' : '?') . $queryString;
        }

        return $url;
    }

    /**
     * Executes a GET request and returns decoded JSON response data.
     *
     * @param string                                                                             $url         Target URL or template path.
     * @param array<string, bool|float|int|string>                                               $pathParams  Path parameters to interpolate.
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams Query string parameters.
     * @param array<string, mixed>                                                               $options     Additional Guzzle request options.
     *
     * @return array<string, mixed> Decoded JSON response.
     *
     * @throws HttpClientException If the request fails.
     */
    protected function getJson(
        string $url,
        array $pathParams = [],
        array $queryParams = [],
        array $options = [],
    ): array {
        return $this->requestJson('GET', $url, $pathParams, $queryParams, $options);
    }

    /**
     * Executes a POST request with JSON payload and returns decoded response data.
     *
     * @param string                                                                             $url         Target URL or template path.
     * @param array<string, mixed>                                                               $data        Payload data to encode as JSON.
     * @param array<string, bool|float|int|string>                                               $pathParams  Path parameters to interpolate.
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams Query string parameters.
     * @param array<string, mixed>                                                               $options     Additional Guzzle request options.
     *
     * @return array<string, mixed> Decoded JSON response.
     *
     * @throws HttpClientException If the request fails.
     */
    protected function postJson(
        string $url,
        array $data = [],
        array $pathParams = [],
        array $queryParams = [],
        array $options = [],
    ): array {
        $options['json'] = $data;

        return $this->requestJson('POST', $url, $pathParams, $queryParams, $options);
    }

    /**
     * Executes a PUT request with JSON payload and returns decoded response data.
     *
     * @param string                                                                             $url         Target URL or template path.
     * @param array<string, mixed>                                                               $data        Payload data to encode as JSON.
     * @param array<string, bool|float|int|string>                                               $pathParams  Path parameters to interpolate.
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams Query string parameters.
     * @param array<string, mixed>                                                               $options     Additional Guzzle request options.
     *
     * @return array<string, mixed> Decoded JSON response.
     *
     * @throws HttpClientException If the request fails.
     */
    protected function putJson(
        string $url,
        array $data = [],
        array $pathParams = [],
        array $queryParams = [],
        array $options = [],
    ): array {
        $options['json'] = $data;

        return $this->requestJson('PUT', $url, $pathParams, $queryParams, $options);
    }

    /**
     * Executes a PATCH request with JSON payload and returns decoded response data.
     *
     * @param string                                                                             $url         Target URL or template path.
     * @param array<string, mixed>                                                               $data        Payload data to encode as JSON.
     * @param array<string, bool|float|int|string>                                               $pathParams  Path parameters to interpolate.
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams Query string parameters.
     * @param array<string, mixed>                                                               $options     Additional Guzzle request options.
     *
     * @return array<string, mixed> Decoded JSON response.
     *
     * @throws HttpClientException If the request fails.
     */
    protected function patchJson(
        string $url,
        array $data = [],
        array $pathParams = [],
        array $queryParams = [],
        array $options = [],
    ): array {
        $options['json'] = $data;

        return $this->requestJson('PATCH', $url, $pathParams, $queryParams, $options);
    }

    /**
     * Executes a DELETE request and returns decoded JSON response data.
     *
     * @param string                                                                             $url         Target URL or template path.
     * @param array<string, bool|float|int|string>                                               $pathParams  Path parameters to interpolate.
     * @param array<string, array<int|string, bool|float|int|string>|bool|float|int|string|null> $queryParams Query string parameters.
     * @param array<string, mixed>                                                               $options     Additional Guzzle request options.
     *
     * @return array<string, mixed> Decoded JSON response.
     *
     * @throws HttpClientException If the request fails.
     */
    protected function deleteJson(
        string $url,
        array $pathParams = [],
        array $queryParams = [],
        array $options = [],
    ): array {
        return $this->requestJson('DELETE', $url, $pathParams, $queryParams, $options);
    }

    /**
     * Logs the upstream HTTP failure and throws an HttpClientException.
     *
     * @param string         $method     HTTP request method.
     * @param string         $url        Full request URL.
     * @param int            $statusCode HTTP response status code.
     * @param string         $body       Response body string.
     * @param float          $durationMs Request execution time in milliseconds.
     * @param Throwable|null $previous   Original exception if rethrown.
     *
     * @throws HttpClientException
     */
    private function handleHttpError(
        string $method,
        string $url,
        int $statusCode,
        string $body,
        float $durationMs,
        ?Throwable $previous = null,
    ): never {
        $logContext = [
            'method' => $method,
            'url' => $url,
            'status_code' => $statusCode,
            'duration_ms' => $durationMs,
        ];

        if ($statusCode >= 500) {
            if ($previous !== null) {
                $logContext['exception'] = $previous;
            }
            $this->logger->error('HTTP request failed with server error', $logContext);
        } else {
            if ($previous !== null) {
                $logContext['error'] = $previous->getMessage();
            }
            $this->logger->info('HTTP request failed with client error', $logContext);
        }

        throw new HttpClientException(
            message: "Upstream API $method request failed with HTTP $statusCode for URL: $url",
            method: $method,
            url: $url,
            upstreamStatusCode: $statusCode,
            responseBody: $body,
            previous: $previous,
        );
    }

    /**
     * Decodes a JSON response string into an associative array.
     *
     * @param string $body   Raw response body string.
     * @param string $method HTTP request method for context.
     * @param string $url    Request URL for context.
     *
     * @return array<string, mixed> Decoded JSON data.
     *
     * @throws HttpClientException If JSON decoding fails.
     */
    private function decodeJson(string $body, string $method, string $url): array
    {
        if (trim($body) === '') {
            return [];
        }

        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($data)) {
                throw new HttpClientException(
                    message: "JSON response from $method $url did not decode to an array (got " . get_debug_type($data) . ').',
                    method: $method,
                    url: $url,
                    responseBody: $body,
                );
            }

            /** @var array<string, mixed> */
            return $data;
        } catch (JsonException $e) {
            throw new HttpClientException(
                message: "Failed to decode JSON response from $method $url: {$e->getMessage()}",
                method: $method,
                url: $url,
                responseBody: $body,
                previous: $e,
            );
        }
    }
}
