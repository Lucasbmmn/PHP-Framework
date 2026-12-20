<?php

declare(strict_types=1);

namespace Tests\Integration;

use FastRoute\RouteCollector;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Application\ApplicationBuilder;
use Lucasbmmn\Framework\Application\ApplicationInterface;
use Lucasbmmn\Framework\Application\Property\AppProperties;
use Lucasbmmn\Framework\Infrastructure\Config\Enum\EnvironmentEnum;
use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\Property\RoutingProperties;
use Lucasbmmn\Framework\Presentation\Routing\RouteLoaderInterface;
use Lucasbmmn\Framework\Security\Property\SecurityProperties;
use Lucasbmmn\Framework\Validation\Attribute\Length;
use Lucasbmmn\Framework\Validation\Attribute\NotBlank;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class CreateUserTestDto
{
    public function __construct(
        #[NotBlank(message: 'Username cannot be blank.')]
        #[Length(min: 3, max: 20, message: 'Username must be between 3 and 20 characters.')]
        public string $username = '',
    ) {}
}

final readonly class TestApiController extends BaseController
{
    public function hello(string $name): ResponseInterface
    {
        return $this->json(['message' => "Hello, $name!"]);
    }

    public function createUser(ServerRequestInterface $request): ResponseInterface
    {
        /** @var CreateUserTestDto $dto */
        $dto = $this->validateRequest($request, CreateUserTestDto::class);

        return $this->json(
            ['status' => 'created', 'username' => $dto->username],
            HttpStatus::CREATED,
        );
    }

    public function secret(): ResponseInterface
    {
        return $this->json(['secret' => 'top-secret-data']);
    }
}

final class HttpKernelIntegrationTest extends TestCase
{
    private ApplicationInterface $app;

    #[Override]
    protected function setUp(): void
    {
        $routeLoader = new class implements RouteLoaderInterface {
            #[Override]
            public function loadRoutes(RouteCollector $collector): void
            {
                $collector->addRoute('GET', '/hello/{name}', [TestApiController::class, 'hello']);
                $collector->addRoute('POST', '/users', [TestApiController::class, 'createUser']);
                $collector->addRoute('GET', '/secret', [TestApiController::class, 'secret']);
            }
        };

        $securityProperties = new SecurityProperties(
            defaultRequired: false,
            whitelist: [],
            blacklist: ['/secret', '/api/secret'],
        );

        $routingProperties = new RoutingProperties('/api');
        $appProperties = new AppProperties(
            EnvironmentEnum::TESTING,
            debug: true,
        );

        $this->app = new ApplicationBuilder(dirname(__DIR__, 2))
            ->withDefinition(RouteLoaderInterface::class, $routeLoader)
            ->withDefinition(SecurityProperties::class, $securityProperties)
            ->withDefinition(RoutingProperties::class, $routingProperties)
            ->withDefinition(AppProperties::class, $appProperties)
            ->build();
    }

    public function testGetDispatchesThroughFullPipelineAndReturnsJson(): void
    {
        $request = new ServerRequest('GET', '/api/hello/Antigravity');
        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($response->hasHeader('X-Request-Id'));
        self::assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));

        $body = json_decode((string) $response->getBody(), true);
        self::assertIsArray($body);
        self::assertSame(['message' => 'Hello, Antigravity!'], $body);
    }

    public function testPostParsesJsonBodyHydratesDtoAndReturnsCreatedResponse(): void
    {
        $payload = json_encode(['username' => 'lucas_tester']);
        $request = new ServerRequest('POST', '/api/users', [
            'Content-Type' => 'application/json',
        ], $payload !== false ? $payload : '');

        $response = $this->app->handle($request);

        self::assertSame(201, $response->getStatusCode());
        self::assertTrue($response->hasHeader('X-Request-Id'));

        $body = json_decode((string) $response->getBody(), true);
        self::assertIsArray($body);
        self::assertSame('created', $body['status']);
        self::assertSame('lucas_tester', $body['username']);
    }

    public function testPostValidationFailureReturns422WithViolations(): void
    {
        $payload = json_encode(['username' => 'ab']); // Fails min: 3 length constraint
        $request = new ServerRequest('POST', '/api/users', [
            'Content-Type' => 'application/json',
        ], $payload !== false ? $payload : '');

        $response = $this->app->handle($request);

        self::assertSame(422, $response->getStatusCode());
        self::assertTrue($response->hasHeader('X-Request-Id'));

        $body = json_decode((string) $response->getBody(), true);
        self::assertIsArray($body);
        self::assertArrayHasKey('violations', $body);

        $violations = $body['violations'];
        self::assertIsArray($violations);
        self::assertArrayHasKey('username', $violations);

        $usernameViolations = $violations['username'];
        self::assertIsArray($usernameViolations);
        self::assertContains('Username must be between 3 and 20 characters.', $usernameViolations);
    }

    public function testNotFoundRouteReturns404FormattedError(): void
    {
        $request = new ServerRequest('GET', '/api/non-existent-endpoint');
        $response = $this->app->handle($request);

        self::assertSame(404, $response->getStatusCode());
        self::assertTrue($response->hasHeader('X-Request-Id'));

        $body = json_decode((string) $response->getBody(), true);
        self::assertIsArray($body);
        self::assertSame(404, $body['status']);
    }

    public function testMethodNotAllowedReturns405(): void
    {
        $request = new ServerRequest('DELETE', '/api/hello/Antigravity');
        $response = $this->app->handle($request);

        self::assertSame(405, $response->getStatusCode());
        self::assertTrue($response->hasHeader('X-Request-Id'));
    }

    public function testProtectedEndpointReturns401WhenUnauthenticated(): void
    {
        $request = new ServerRequest('GET', '/api/secret');
        $response = $this->app->handle($request);

        self::assertSame(401, $response->getStatusCode());
        self::assertTrue($response->hasHeader('X-Request-Id'));

        $body = json_decode((string) $response->getBody(), true);
        self::assertIsArray($body);
        self::assertSame(401, $body['status']);
    }
}
