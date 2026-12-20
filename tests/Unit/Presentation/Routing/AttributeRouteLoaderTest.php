<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Routing;

use FastRoute\DataGenerator\GroupCountBased as DataGenerator;
use FastRoute\Dispatcher;
use FastRoute\Dispatcher\GroupCountBased as DispatcherGroupCountBased;
use FastRoute\RouteCollector;
use FastRoute\RouteParser\Std;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Delete;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Get;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Patch;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Post;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Put;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Lucasbmmn\Framework\Presentation\Routing\AttributeRouteLoader;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use ReflectionMethod;

// --- Test Fixture Controllers (project-agnostic) ---

#[Route('/api/test')]
final class DummyPrefixedController
{
    #[Get]
    public function index(): void {}

    #[Get('/{id:\d+}')]
    public function show(): void {}

    #[Post]
    public function store(): void {}

    #[Put('/{id:\d+}')]
    public function update(): void {}

    #[Delete('/{id:\d+}')]
    public function destroy(): void {}

    #[Patch('/{id:\d+}')]
    public function patch(): void {}

    #[Route('/multi-method', methods: ['GET', 'POST'])]
    public function multi(): void {}

    public function ignoredMethod(): void {}
}

final class DummyNoPrefixController
{
    #[Get('/standalone')]
    public function standalone(): void {}

    #[Get('/')]
    public function root(): void {}
}

#[Route('/api/fixture')]
final class DummyFixtureController
{
    #[Get]
    public function getFixture(): void {}
}

abstract class DummyAbstractController
{
    #[Get('/abstract')]
    public function abstractAction(): void {}
}

interface DummyInterface
{
    #[Get('/interface')]
    public function interfaceAction(): void;
}

// @phpstan-ignore trait.unused
trait DummyTrait
{
    #[Get('/trait')]
    public function traitAction(): void {}
}

enum DummyEnum: string
{
    case ACTION = 'action';

    #[Get('/enum')]
    public function enumAction(): void {}
}

// --- Test Suite ---

final class AttributeRouteLoaderTest extends TestCase
{
    private AttributeRouteLoader $loader;
    private RouteCollector $collector;

    #[Override]
    protected function setUp(): void
    {
        $this->loader = new AttributeRouteLoader(__DIR__, new NullLogger(), 'Tests\Unit\Presentation\Routing');
        $this->collector = new RouteCollector(new Std(), new DataGenerator());
    }

    /**
     * @param class-string          $controllerClass
     * @param array<string, string> $expectedParams
     */
    #[DataProvider('routedEndpointsProvider')]
    public function testRegistersAndDispatchesRoutes(
        string $controllerClass,
        string $httpMethod,
        string $uri,
        string $expectedMethodName,
        array $expectedParams,
    ): void {
        $this->loader->registerClassRoutes($this->collector, $controllerClass);

        $dispatcher = new DispatcherGroupCountBased($this->collector->getData());
        $routeInfo = $dispatcher->dispatch($httpMethod, $uri);

        self::assertSame(Dispatcher::FOUND, $routeInfo[0]);
        self::assertSame([$controllerClass, $expectedMethodName], $routeInfo[1]);
        self::assertSame($expectedParams, $routeInfo[2]);
    }

    /**
     * @return array<string, array{0: class-string, 1: string, 2: string, 3: string, 4: array<string, string>}>
     */
    public static function routedEndpointsProvider(): iterable
    {
        return [
            'GET prefixed index' => [DummyPrefixedController::class, 'GET', '/api/test', 'index', []],
            'GET prefixed with param' => [DummyPrefixedController::class, 'GET', '/api/test/123', 'show', ['id' => '123']],
            'POST prefixed store' => [DummyPrefixedController::class, 'POST', '/api/test', 'store', []],
            'PUT prefixed with param' => [DummyPrefixedController::class, 'PUT', '/api/test/456', 'update', ['id' => '456']],
            'DELETE prefixed with param' => [DummyPrefixedController::class, 'DELETE', '/api/test/789', 'destroy', ['id' => '789']],
            'PATCH prefixed with param' => [DummyPrefixedController::class, 'PATCH', '/api/test/999', 'patch', ['id' => '999']],
            'Multi-method route via GET' => [DummyPrefixedController::class, 'GET', '/api/test/multi-method', 'multi', []],
            'Multi-method route via POST' => [DummyPrefixedController::class, 'POST', '/api/test/multi-method', 'multi', []],
            'GET standalone without prefix' => [DummyNoPrefixController::class, 'GET', '/standalone', 'standalone', []],
            'GET root path' => [DummyNoPrefixController::class, 'GET', '/', 'root', []],
        ];
    }

    /**
     * @param class-string $controllerClass
     */
    #[DataProvider('unroutedRequestsProvider')]
    public function testUnroutedRequestsReturnNotFound(
        string $controllerClass,
        string $httpMethod,
        string $uri,
    ): void {
        $this->loader->registerClassRoutes($this->collector, $controllerClass);

        $dispatcher = new DispatcherGroupCountBased($this->collector->getData());
        $routeInfo = $dispatcher->dispatch($httpMethod, $uri);

        self::assertSame(Dispatcher::NOT_FOUND, $routeInfo[0]);
    }

    /**
     * @return array<string, array{0: class-string, 1: string, 2: string}>
     */
    public static function unroutedRequestsProvider(): iterable
    {
        return [
            'non-existent path' => [DummyPrefixedController::class, 'GET', '/api/test/unknown'],
            'un-annotated public method' => [DummyPrefixedController::class, 'GET', '/api/test/ignoredMethod'],
            'wrong param format (alpha)' => [DummyPrefixedController::class, 'GET', '/api/test/abc'],
            'root on prefixed controller' => [DummyPrefixedController::class, 'GET', '/'],
        ];
    }

    /**
     * @param class-string $nonInstantiableClass
     */
    #[DataProvider('nonInstantiableClassesProvider')]
    public function testIgnoresNonInstantiableClasses(string $nonInstantiableClass): void
    {
        $this->loader->registerClassRoutes($this->collector, $nonInstantiableClass);

        self::assertSame([], $this->collector->getData()[0]); // static routes empty
        self::assertSame([], $this->collector->getData()[1]); // dynamic routes empty
    }

    /**
     * @return array<string, array{0: class-string}>
     */
    public static function nonInstantiableClassesProvider(): iterable
    {
        return [
            'abstract class' => [DummyAbstractController::class],
            'interface' => [DummyInterface::class],
            'trait' => [DummyTrait::class],
            'enum' => [DummyEnum::class],
        ];
    }

    public function testLoadRoutesGracefullyHandlesNonExistentDirectory(): void
    {
        $loader = new AttributeRouteLoader('/non/existent/path', new NullLogger());
        $collector = new RouteCollector(new Std(), new DataGenerator());

        $loader->loadRoutes($collector);

        self::assertSame([], $collector->getData()[0]);
        self::assertSame([], $collector->getData()[1]);
    }

    public function testLoadRoutesScansDirectoryAndRegistersAttributedControllers(): void
    {
        $tempDir = sys_get_temp_dir() . '/ctrl_fixtures_' . uniqid();
        mkdir($tempDir, 0o777, true);

        $fixtureFile = $tempDir . '/DummyFixtureController.php';
        file_put_contents($fixtureFile, '<?php // placeholder');

        $loader = new AttributeRouteLoader($tempDir, new NullLogger(), 'Tests\Unit\Presentation\Routing');
        $collector = new RouteCollector(new Std(), new DataGenerator());
        $loader->loadRoutes($collector);

        $routes = $collector->getData()[0];
        self::assertIsArray($routes);
        self::assertNotSame([], $routes); // Static routes collected
        self::assertArrayHasKey('GET', $routes);

        $getRoutes = $routes['GET'];
        self::assertIsArray($getRoutes);
        self::assertArrayHasKey('/api/fixture', $getRoutes);

        unlink($fixtureFile);
        rmdir($tempDir);
    }

    #[DataProvider('resolveClassNameProvider')]
    public function testResolveClassName(string $sourceDir, string $baseNamespace, string $filePath, ?string $expectedClassName): void
    {
        $loader = new AttributeRouteLoader($sourceDir, new NullLogger(), $baseNamespace);
        $method = new ReflectionMethod(AttributeRouteLoader::class, 'resolveClassName');
        self::assertSame($expectedClassName, $method->invoke($loader, $filePath));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: ?string}>
     */
    public static function resolveClassNameProvider(): iterable
    {
        return [
            'non-existent source directory' => ['/non/existent/src', 'App', __FILE__, null],
            'non-existent file' => [__DIR__, 'Tests\Unit\Presentation\Routing', '/non/existent/File.php', null],
            'file outside source directory' => [__DIR__, 'Tests\Unit\Presentation\Routing', dirname(__DIR__, 4) . '/phpunit.xml', null],
            'valid controller file in dir' => [__DIR__, 'Tests\Unit\Presentation\Routing', __FILE__, 'Tests\Unit\Presentation\Routing\AttributeRouteLoaderTest'],
        ];
    }

    public function testRegisterClassRoutesThrowsOnUnreflectableClass(): void
    {
        $loader = new AttributeRouteLoader(__DIR__, new NullLogger());
        $collector = new RouteCollector(new Std(), new DataGenerator());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Cannot reflect controller class 'NonExistentClass\\Controller': Class \"NonExistentClass\\Controller\" does not exist");

        // @phpstan-ignore argument.type (Testing invalid class-string resolution)
        $loader->registerClassRoutes($collector, 'NonExistentClass\Controller');
    }
}
