<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Controller;

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Pagination\PageRequest;
use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterInterface;
use Lucasbmmn\Framework\Validation\RequestHydratorInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use stdClass;

/**
 * Test subclass exposing protected methods for testing.
 */
final readonly class ConcreteTestController extends BaseController
{
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callRespond(
        mixed $data = null,
        string $format = 'json',
        HttpStatus $status = HttpStatus::OK,
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->respond($data, $format, $status, $headers, $options);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $dtoClass
     *
     * @return T
     */
    public function callValidateRequest(ServerRequestInterface $request, string $dtoClass): object
    {
        return $this->validateRequest($request, $dtoClass);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callJson(
        mixed $data,
        HttpStatus $status = HttpStatus::OK,
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->json($data, $status, $headers, $options);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callHtml(
        mixed $html,
        HttpStatus $status = HttpStatus::OK,
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->html($html, $status, $headers, $options);
    }

    public function callRedirect(string $url, HttpStatus $status = HttpStatus::FOUND): ResponseInterface
    {
        return $this->redirect($url, $status);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callRender(
        string $template,
        mixed $data = null,
        HttpStatus $status = HttpStatus::OK,
        ?string $engine = null,
        array $headers = [],
        array $options = [],
    ): ResponseInterface {
        return $this->render($template, $data, $status, $engine, $headers, $options);
    }

    public function callGetPageRequest(
        ServerRequestInterface $request,
        int $defaultLimit = 10,
        int $maxLimit = 100,
    ): PageRequest {
        return $this->getPageRequest($request, $defaultLimit, $maxLimit);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callOk(mixed $body = null, string $format = 'json', array $headers = [], array $options = []): ResponseInterface
    {
        return $this->ok($body, $format, $headers, $options);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callCreated(mixed $body = null, string $format = 'json', array $headers = [], array $options = []): ResponseInterface
    {
        return $this->created($body, $format, $headers, $options);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callAccepted(mixed $body = null, string $format = 'json', array $headers = [], array $options = []): ResponseInterface
    {
        return $this->accepted($body, $format, $headers, $options);
    }

    public function callNoContent(): ResponseInterface
    {
        return $this->noContent();
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callBadRequest(mixed $body = null, string $format = 'json', array $headers = [], array $options = []): ResponseInterface
    {
        return $this->badRequest($body, $format, $headers, $options);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callUnauthorized(mixed $body = null, string $format = 'json', array $headers = [], array $options = []): ResponseInterface
    {
        return $this->unauthorized($body, $format, $headers, $options);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callForbidden(mixed $body = null, string $format = 'json', array $headers = [], array $options = []): ResponseInterface
    {
        return $this->forbidden($body, $format, $headers, $options);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callNotFound(mixed $body = null, string $format = 'json', array $headers = [], array $options = []): ResponseInterface
    {
        return $this->notFound($body, $format, $headers, $options);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callConflict(mixed $body = null, string $format = 'json', array $headers = [], array $options = []): ResponseInterface
    {
        return $this->conflict($body, $format, $headers, $options);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>  $options
     */
    public function callUnprocessableContent(mixed $body = null, string $format = 'json', array $headers = [], array $options = []): ResponseInterface
    {
        return $this->unprocessableContent($body, $format, $headers, $options);
    }
}

final class BaseControllerTest extends TestCase
{
    private ResponseFactoryInterface $responseFactory;
    private RequestHydratorInterface $requestHydrator;
    private ResponseFormatterInterface $responseFormatter;
    private ConcreteTestController $controller;

    #[Override]
    protected function setUp(): void
    {
        $this->responseFactory = new HttpFactory();
        $this->requestHydrator = self::createStub(RequestHydratorInterface::class);
        $this->responseFormatter = self::createStub(ResponseFormatterInterface::class);

        $this->controller = new ConcreteTestController(
            responseFactory: $this->responseFactory,
            requestHydrator: $this->requestHydrator,
            responseFormatter: $this->responseFormatter,
        );
    }

    public function testRespondFormatsDataAndAppendsCustomHeaders(): void
    {
        $dummyResponse = $this->responseFactory->createResponse(200);

        $mockFormatter = $this->createMock(ResponseFormatterInterface::class);
        $mockFormatter->expects(self::once())
            ->method('format')
            ->with(['key' => 'value'], 'json', HttpStatus::OK, ['option' => true])
            ->willReturn($dummyResponse);

        $controller = new ConcreteTestController(
            responseFactory: $this->responseFactory,
            requestHydrator: $this->requestHydrator,
            responseFormatter: $mockFormatter,
        );

        $response = $controller->callRespond(
            data: ['key' => 'value'],
            format: 'json',
            status: HttpStatus::OK,
            headers: ['X-Custom-Header' => 'CustomValue'],
            options: ['option' => true],
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('CustomValue', $response->getHeaderLine('X-Custom-Header'));
    }

    public function testValidateRequestDelegatesToRequestHydrator(): void
    {
        $request = new ServerRequest('POST', '/api/test');
        $expectedDto = new stdClass();

        $mockHydrator = $this->createMock(RequestHydratorInterface::class);
        $mockHydrator->expects(self::once())
            ->method('hydrateAndValidate')
            ->with($request, stdClass::class)
            ->willReturn($expectedDto);

        $controller = new ConcreteTestController(
            responseFactory: $this->responseFactory,
            requestHydrator: $mockHydrator,
            responseFormatter: $this->responseFormatter,
        );

        $result = $controller->callValidateRequest($request, stdClass::class);

        self::assertSame($expectedDto, $result);
    }

    public function testJsonMethodShortcut(): void
    {
        $dummyResponse = $this->responseFactory->createResponse(200);

        $mockFormatter = $this->createMock(ResponseFormatterInterface::class);
        $mockFormatter->expects(self::once())
            ->method('format')
            ->with(['hello' => 'world'], 'json', HttpStatus::OK, [])
            ->willReturn($dummyResponse);

        $controller = new ConcreteTestController(
            responseFactory: $this->responseFactory,
            requestHydrator: $this->requestHydrator,
            responseFormatter: $mockFormatter,
        );

        $response = $controller->callJson(['hello' => 'world']);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testHtmlMethodShortcut(): void
    {
        $dummyResponse = $this->responseFactory->createResponse(200);

        $mockFormatter = $this->createMock(ResponseFormatterInterface::class);
        $mockFormatter->expects(self::once())
            ->method('format')
            ->with('<h1>Hello</h1>', 'html', HttpStatus::OK, [])
            ->willReturn($dummyResponse);

        $controller = new ConcreteTestController(
            responseFactory: $this->responseFactory,
            requestHydrator: $this->requestHydrator,
            responseFormatter: $mockFormatter,
        );

        $response = $controller->callHtml('<h1>Hello</h1>');
        self::assertSame(200, $response->getStatusCode());
    }

    public function testRedirectCreatesResponseWithLocationHeader(): void
    {
        $response = $this->controller->callRedirect('/dashboard', HttpStatus::MOVED_PERMANENTLY);

        self::assertSame(301, $response->getStatusCode());
        self::assertSame('/dashboard', $response->getHeaderLine('Location'));
    }

    public function testRenderPassesTemplateAndEngineInOptions(): void
    {
        $dummyResponse = $this->responseFactory->createResponse(200);

        $mockFormatter = $this->createMock(ResponseFormatterInterface::class);
        $mockFormatter->expects(self::once())
            ->method('format')
            ->with(
                ['title' => 'Home'],
                'html',
                HttpStatus::OK,
                [
                    'template' => 'home.tpl',
                    'engine' => 'smarty',
                ],
            )
            ->willReturn($dummyResponse);

        $controller = new ConcreteTestController(
            responseFactory: $this->responseFactory,
            requestHydrator: $this->requestHydrator,
            responseFormatter: $mockFormatter,
        );

        $response = $controller->callRender(
            template: 'home.tpl',
            data: ['title' => 'Home'],
            status: HttpStatus::OK,
            engine: 'smarty',
        );

        self::assertSame(200, $response->getStatusCode());
    }

    /**
     * @param array<string, mixed> $queryParams
     */
    #[DataProvider('pageRequestProvider')]
    public function testGetPageRequestParsesQueryParameters(
        array $queryParams,
        int $expectedPage,
        int $expectedOffset,
        int $expectedLimit,
    ): void {
        $request = new ServerRequest('GET', '/items')->withQueryParams($queryParams);
        $pageRequest = $this->controller->callGetPageRequest($request, defaultLimit: 10, maxLimit: 50);

        self::assertSame($expectedPage, $pageRequest->getPage());
        self::assertSame($expectedOffset, $pageRequest->getOffset());
        self::assertSame($expectedLimit, $pageRequest->getLimit());
    }

    public static function pageRequestProvider(): iterable
    {
        return [
            'empty query uses defaults' => [
                'queryParams' => [],
                'expectedPage' => 1,
                'expectedOffset' => 0,
                'expectedLimit' => 10,
            ],
            'custom page and limit' => [
                'queryParams' => ['page' => '3', 'limit' => '15'],
                'expectedPage' => 3,
                'expectedOffset' => 30,
                'expectedLimit' => 15,
            ],
            'per_page parameter alias' => [
                'queryParams' => ['page' => '2', 'per_page' => '20'],
                'expectedPage' => 2,
                'expectedOffset' => 20,
                'expectedLimit' => 20,
            ],
            'explicit offset calculates page' => [
                'queryParams' => ['offset' => '25', 'limit' => '10'],
                'expectedPage' => 3,
                'expectedOffset' => 25,
                'expectedLimit' => 10,
            ],
            'limit exceeding maxLimit is clamped' => [
                'queryParams' => ['limit' => '500'],
                'expectedPage' => 1,
                'expectedOffset' => 0,
                'expectedLimit' => 50,
            ],
            'invalid negative parameters default safely' => [
                'queryParams' => ['page' => '-5', 'limit' => '0'],
                'expectedPage' => 1,
                'expectedOffset' => 0,
                'expectedLimit' => 10,
            ],
        ];
    }

    #[DataProvider('httpStatusHelpersProvider')]
    public function testHttpStatusHelperMethods(string $method, HttpStatus $expectedStatus): void
    {
        $dummyResponse = $this->responseFactory->createResponse($expectedStatus->value);

        if ($expectedStatus !== HttpStatus::NO_CONTENT) {
            $mockFormatter = $this->createMock(ResponseFormatterInterface::class);
            $mockFormatter->expects(self::once())
                ->method('format')
                ->with(['data'], 'json', $expectedStatus, [])
                ->willReturn($dummyResponse);

            $controller = new ConcreteTestController(
                responseFactory: $this->responseFactory,
                requestHydrator: $this->requestHydrator,
                responseFormatter: $mockFormatter,
            );

            $callable = [$controller, $method];
            self::assertIsCallable($callable);
            $response = $callable(['data']);
        } else {
            $callable = [$this->controller, $method];
            self::assertIsCallable($callable);
            $response = $callable();
        }

        self::assertInstanceOf(ResponseInterface::class, $response);
        self::assertSame($expectedStatus->value, $response->getStatusCode());
    }

    public static function httpStatusHelpersProvider(): iterable
    {
        return [
            'ok (200)' => ['callOk', HttpStatus::OK],
            'created (201)' => ['callCreated', HttpStatus::CREATED],
            'accepted (202)' => ['callAccepted', HttpStatus::ACCEPTED],
            'noContent (204)' => ['callNoContent', HttpStatus::NO_CONTENT],
            'badRequest (400)' => ['callBadRequest', HttpStatus::BAD_REQUEST],
            'unauthorized (401)' => ['callUnauthorized', HttpStatus::UNAUTHORIZED],
            'forbidden (403)' => ['callForbidden', HttpStatus::FORBIDDEN],
            'notFound (404)' => ['callNotFound', HttpStatus::NOT_FOUND],
            'conflict (409)' => ['callConflict', HttpStatus::CONFLICT],
            'unprocessableContent (422)' => ['callUnprocessableContent', HttpStatus::UNPROCESSABLE_ENTITY],
        ];
    }
}
