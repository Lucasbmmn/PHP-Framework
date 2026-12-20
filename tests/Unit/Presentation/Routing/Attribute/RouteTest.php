<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Routing\Attribute;

use Lucasbmmn\Framework\Presentation\Routing\Attribute\Delete;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Get;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Patch;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Post;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Put;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RouteTest extends TestCase
{
    /**
     * @param list<string>|string $methods
     * @param list<string>        $expectedMethods
     */
    #[DataProvider('routeDataProvider')]
    public function testRoute(
        string $path,
        array|string $methods,
        ?string $name,
        string $expectedPath,
        array $expectedMethods,
        ?string $expectedName,
    ): void {
        $route = new Route($path, $methods, $name);

        self::assertSame($expectedPath, $route->getPath());
        self::assertSame($expectedMethods, $route->getMethods());
        self::assertSame($expectedName, $route->getName());
    }

    /**
     * @return array<string, array{0: string, 1: list<string>|string, 2: string|null, 3: string, 4: list<string>, 5: string|null}>
     */
    public static function routeDataProvider(): iterable
    {
        return [
            'single method lowercase' => ['/examples', 'get', 'examples.list', '/examples', ['GET'], 'examples.list'],
            'multiple methods' => ['/examples', ['get', 'post'], null, '/examples', ['GET', 'POST'], null],
            'mixed case methods' => ['/items', ['GET', 'pOsT', 'delete'], 'items.all', '/items', ['GET', 'POST', 'DELETE'], 'items.all'],
            'default values' => ['', 'GET', null, '', ['GET'], null],
        ];
    }

    public function testRouteDefaultsWithoutArguments(): void
    {
        $route = new Route();

        self::assertSame('', $route->getPath());
        self::assertSame(['GET'], $route->getMethods());
        self::assertNull($route->getName());
    }

    /**
     * @param class-string<Route> $attributeClass
     * @param list<string>        $expectedMethods
     */
    #[DataProvider('helperAttributesProvider')]
    public function testHelperAttributes(
        string $attributeClass,
        string $path,
        ?string $name,
        array $expectedMethods,
    ): void {
        /** @var Route $attribute */
        // @phpstan-ignore argument.type (Instantiating subclass attribute with specialized constructor)
        $attribute = new $attributeClass($path, $name);

        self::assertSame($path, $attribute->getPath());
        self::assertSame($expectedMethods, $attribute->getMethods());
        self::assertSame($name, $attribute->getName());
    }

    /**
     * @return array<string, array{0: class-string<Route>, 1: string, 2: string|null, 3: list<string>}>
     */
    public static function helperAttributesProvider(): iterable
    {
        return [
            'Get helper' => [Get::class, '/items', 'items.get', ['GET']],
            'Post helper' => [Post::class, '/items', 'items.create', ['POST']],
            'Put helper' => [Put::class, '/items/1', 'items.update', ['PUT']],
            'Delete helper' => [Delete::class, '/items/1', 'items.delete', ['DELETE']],
            'Patch helper' => [Patch::class, '/items/1', 'items.patch', ['PATCH']],
        ];
    }

    /**
     * @param class-string<Route> $attributeClass
     * @param list<string>        $expectedMethods
     */
    #[DataProvider('helperAttributeDefaultsProvider')]
    public function testHelperAttributeDefaults(
        string $attributeClass,
        array $expectedMethods,
    ): void {
        /** @var Route $attribute */
        $attribute = new $attributeClass();

        self::assertSame('', $attribute->getPath());
        self::assertSame($expectedMethods, $attribute->getMethods());
        self::assertNull($attribute->getName());
    }

    /**
     * @return array<string, array{0: class-string<Route>, 1: list<string>}>
     */
    public static function helperAttributeDefaultsProvider(): iterable
    {
        return [
            'Get default' => [Get::class, ['GET']],
            'Post default' => [Post::class, ['POST']],
            'Put default' => [Put::class, ['PUT']],
            'Delete default' => [Delete::class, ['DELETE']],
            'Patch default' => [Patch::class, ['PATCH']],
        ];
    }
}
