<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Routing;

use ArrayIterator;
use Countable;
use DateTimeInterface;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Iterator;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Presentation\Routing\ActionArgumentResolver;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionException;
use stdClass;
use ValueError;

enum StatusEnum: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}

final class SampleActionController
{
    public function noParams(): ResponseInterface
    {
        return new Response(200, [], 'no-params');
    }

    public function onlyRequest(ServerRequestInterface $request): ResponseInterface
    {
        return new Response(200, [], 'only-request');
    }

    public function typedRouteParam(int $id): ResponseInterface
    {
        return new Response(200, [], "id:$id");
    }

    public function multipleTypedParams(int $id, string $slug, float $score, bool $active): ResponseInterface
    {
        return new Response(200, [], "$id-$slug-$score-" . ($active ? '1' : '0'));
    }

    public function requestAndRouteParams(ServerRequestInterface $request, int $id): ResponseInterface
    {
        return new Response(200, [], "req-$id");
    }

    public function defaultAndNullableParam(int $id, ?string $filter = null, int $limit = 20): ResponseInterface
    {
        return new Response(200, [], "$id-$filter-$limit");
    }

    public function backedEnumParam(StatusEnum $status): ResponseInterface
    {
        return new Response(200, [], "status:$status->value");
    }

    public function unionParam(int|string $identifier): ResponseInterface
    {
        return new Response(200, [], 'ident:' . gettype($identifier) . ":$identifier");
    }

    /**
     * @param mixed $request
     */
    public function untypedRequest($request): ResponseInterface
    {
        return new Response(200, [], 'untyped-request');
    }

    public function nullableWithoutDefault(?string $extra): ResponseInterface
    {
        return new Response(200, [], 'nullable:' . ($extra ?? 'null'));
    }

    public function unionWithRequest(ServerRequestInterface|stdClass $request): ResponseInterface
    {
        return new Response(200, [], 'union-req');
    }

    /**
     * @param mixed $raw
     */
    public function untypedParam($raw): ResponseInterface
    {
        return new Response(200, [], 'raw:' . (is_scalar($raw) ? (string) $raw : 'null'));
    }

    /**
     * @param list<mixed> $items
     */
    public function arrayParam(array $items): ResponseInterface
    {
        return new Response(200, [], 'count:' . count($items));
    }

    public function defaultBuiltinType(mixed $anything): ResponseInterface
    {
        return new Response(200, [], 'mixed');
    }

    public function customClassParam(stdClass $object): ResponseInterface
    {
        return new Response(200, [], 'custom-class');
    }

    public function unionFloat(bool|float $rate): ResponseInterface
    {
        return new Response(200, [], "rate:$rate");
    }

    /**
     * @param array<string, mixed>|bool $flag
     */
    public function unionBool(array|bool $flag): ResponseInterface
    {
        return new Response(200, [], 'flag:' . ((is_bool($flag) ? $flag : $flag !== []) ? '1' : '0'));
    }

    public function unionUnhandled(DateTimeInterface|stdClass $item): ResponseInterface
    {
        return new Response(200, [], 'unhandled');
    }

    /**
     * @param Countable&Iterator<mixed, mixed> $items
     */
    public function intersectionType(Countable&Iterator $items): ResponseInterface
    {
        return new Response(200, [], 'intersection');
    }

    public function unionEnum(int|StatusEnum $target): ResponseInterface
    {
        return new Response(200, [], 'enum-target');
    }

    public function unionStrictScalar(float|int $score): ResponseInterface
    {
        return new Response(200, [], "score:$score");
    }

    public function camelCaseAction(string $apiKey, int $userId): ResponseInterface
    {
        return new Response(200, [], "$apiKey:$userId");
    }
}

final class ActionArgumentResolverTest extends TestCase
{
    private ActionArgumentResolver $resolver;
    private SampleActionController $controller;

    #[Override]
    protected function setUp(): void
    {
        $this->resolver = new ActionArgumentResolver();
        $this->controller = new SampleActionController();
    }

    public function testResolvesNoParams(): void
    {
        $request = new ServerRequest('GET', '/test');
        $args = $this->resolver->resolveArguments($this->controller, 'noParams', $request);

        self::assertSame([], $args);
    }

    public function testResolvesServerRequest(): void
    {
        $request = new ServerRequest('GET', '/test');
        $args = $this->resolver->resolveArguments($this->controller, 'onlyRequest', $request);

        self::assertSame([$request], $args);
    }

    public function testResolvesTypedRouteParam(): void
    {
        $request = new ServerRequest('GET', '/users/42')->withAttribute('id', '42');
        $args = $this->resolver->resolveArguments($this->controller, 'typedRouteParam', $request);

        self::assertSame([42], $args);
    }

    public function testResolvesMultipleTypedParams(): void
    {
        $request = new ServerRequest('GET', '/items/10/awesome')
            ->withAttribute('id', '10')
            ->withAttribute('slug', 'awesome')
            ->withAttribute('score', '98.5')
            ->withAttribute('active', 'true');

        $args = $this->resolver->resolveArguments($this->controller, 'multipleTypedParams', $request);

        self::assertSame([10, 'awesome', 98.5, true], $args);
    }

    public function testResolvesRequestAndRouteParams(): void
    {
        $request = new ServerRequest('GET', '/users/77')->withAttribute('id', '77');
        $args = $this->resolver->resolveArguments($this->controller, 'requestAndRouteParams', $request);

        self::assertSame([$request, 77], $args);
    }

    public function testResolvesDefaultAndNullableParams(): void
    {
        $request = new ServerRequest('GET', '/search/5')->withAttribute('id', '5');
        $args = $this->resolver->resolveArguments($this->controller, 'defaultAndNullableParam', $request);

        self::assertSame([5, null, 20], $args);

        // When values are provided in attributes
        $requestWithAttrs = new ServerRequest('GET', '/search/5')
            ->withAttribute('id', '5')
            ->withAttribute('filter', 'active')
            ->withAttribute('limit', '50');
        $argsWithAttrs = $this->resolver->resolveArguments($this->controller, 'defaultAndNullableParam', $requestWithAttrs);

        self::assertSame([5, 'active', 50], $argsWithAttrs);
    }

    public function testResolvesBackedEnumFromString(): void
    {
        $request = new ServerRequest('GET', '/items?status=active')->withAttribute('status', 'active');
        $args = $this->resolver->resolveArguments($this->controller, 'backedEnumParam', $request);

        self::assertSame([StatusEnum::Active], $args);
    }

    public function testResolvesBackedEnumFromExistingInstance(): void
    {
        $request = new ServerRequest('GET', '/items')->withAttribute('status', StatusEnum::Inactive);
        $args = $this->resolver->resolveArguments($this->controller, 'backedEnumParam', $request);

        self::assertSame([StatusEnum::Inactive], $args);
    }

    public function testResolvesUnionParam(): void
    {
        $request = new ServerRequest('GET', '/ident/123')->withAttribute('identifier', '123');
        $args = $this->resolver->resolveArguments($this->controller, 'unionParam', $request);

        self::assertSame([123], $args);

        $requestStr = new ServerRequest('GET', '/ident/abc')->withAttribute('identifier', 'abc');
        $argsStr = $this->resolver->resolveArguments($this->controller, 'unionParam', $requestStr);

        self::assertSame(['abc'], $argsStr);
    }

    public function testResolvesUntypedRequest(): void
    {
        $request = new ServerRequest('GET', '/test');
        $args = $this->resolver->resolveArguments($this->controller, 'untypedRequest', $request);

        self::assertSame([$request], $args);
    }

    public function testResolvesNullableWithoutDefaultWhenAbsent(): void
    {
        $request = new ServerRequest('GET', '/test');
        $args = $this->resolver->resolveArguments($this->controller, 'nullableWithoutDefault', $request);

        self::assertSame([null], $args);
    }

    public function testResolvesUnionWithRequest(): void
    {
        $request = new ServerRequest('GET', '/test');
        $args = $this->resolver->resolveArguments($this->controller, 'unionWithRequest', $request);

        self::assertSame([$request], $args);
    }

    public function testResolvesUntypedParamAndNullAttribute(): void
    {
        $request = new ServerRequest('GET', '/test')->withAttribute('raw', 'hello');
        $args = $this->resolver->resolveArguments($this->controller, 'untypedParam', $request);
        self::assertSame(['hello'], $args);

        $requestNull = new ServerRequest('GET', '/test')->withAttribute('raw', null);
        $argsNull = $this->resolver->resolveArguments($this->controller, 'untypedParam', $requestNull);
        self::assertSame([null], $argsNull);
    }

    public function testResolvesArrayParam(): void
    {
        $request = new ServerRequest('GET', '/test')->withAttribute('items', ['foo', 'bar']);
        $args = $this->resolver->resolveArguments($this->controller, 'arrayParam', $request);

        self::assertSame([['foo', 'bar']], $args);
    }

    public function testResolvesDefaultBuiltinType(): void
    {
        $request = new ServerRequest('GET', '/test')->withAttribute('anything', 12345);
        $args = $this->resolver->resolveArguments($this->controller, 'defaultBuiltinType', $request);

        self::assertSame([12345], $args);
    }

    public function testResolvesCustomClassParam(): void
    {
        $obj = new stdClass();
        $obj->id = 1;
        $request = new ServerRequest('GET', '/test')->withAttribute('object', $obj);
        $args = $this->resolver->resolveArguments($this->controller, 'customClassParam', $request);

        self::assertSame([$obj], $args);
    }

    public function testResolvesUnionFloat(): void
    {
        $request = new ServerRequest('GET', '/test')->withAttribute('rate', '3.14');
        $args = $this->resolver->resolveArguments($this->controller, 'unionFloat', $request);

        self::assertSame([3.14], $args);
    }

    public function testResolvesUnionBool(): void
    {
        $requestTrue = new ServerRequest('GET', '/test')->withAttribute('flag', 'true');
        $argsTrue = $this->resolver->resolveArguments($this->controller, 'unionBool', $requestTrue);
        self::assertSame([true], $argsTrue);

        $requestFalse = new ServerRequest('GET', '/test')->withAttribute('flag', '0');
        $argsFalse = $this->resolver->resolveArguments($this->controller, 'unionBool', $requestFalse);
        self::assertSame([false], $argsFalse);
    }

    public function testResolvesUnionUnhandled(): void
    {
        $obj = new stdClass();
        $request = new ServerRequest('GET', '/test')->withAttribute('item', $obj);
        $args = $this->resolver->resolveArguments($this->controller, 'unionUnhandled', $request);

        self::assertSame([$obj], $args);
    }

    public function testResolvesUnionEnumFromString(): void
    {
        $request = new ServerRequest('GET', '/test')->withAttribute('target', 'active');
        $args = $this->resolver->resolveArguments($this->controller, 'unionEnum', $request);

        self::assertSame([StatusEnum::Active], $args);

        $requestInt = new ServerRequest('GET', '/test')->withAttribute('target', '99');
        $argsInt = $this->resolver->resolveArguments($this->controller, 'unionEnum', $requestInt);

        self::assertSame([99], $argsInt);
    }

    public function testThrowsInvalidArgumentExceptionWhenUnionTypeCannotBeCast(): void
    {
        $request = new ServerRequest('GET', '/test')->withAttribute('score', 'not-numeric');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Invalid value 'not-numeric' for parameter '\$score' matching union type int|float.");

        $this->resolver->resolveArguments($this->controller, 'unionStrictScalar', $request);
    }

    public function testThrowsInvalidArgumentExceptionWhenUnionObjectTypeMismatch(): void
    {
        $request = new ServerRequest('GET', '/test')->withAttribute('item', new ArrayIterator());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Invalid value 'ArrayIterator' for parameter '\$item' matching union type DateTimeInterface|stdClass.");

        $this->resolver->resolveArguments($this->controller, 'unionUnhandled', $request);
    }

    public function testResolvesIntersectionType(): void
    {
        $iterator = new ArrayIterator(['a', 'b', 'c']);
        $request = new ServerRequest('GET', '/test')->withAttribute('items', $iterator);
        $args = $this->resolver->resolveArguments($this->controller, 'intersectionType', $request);

        self::assertSame([$iterator], $args);
    }

    public function testThrowsExceptionWhenRequiredParamIsMissing(): void
    {
        $request = new ServerRequest('GET', '/users');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Cannot resolve argument '\$id' for action " . SampleActionController::class . '::typedRouteParam(). No matching route parameter found.');

        $this->resolver->resolveArguments($this->controller, 'typedRouteParam', $request);
    }

    public function testThrowsInvalidArgumentExceptionWhenActionMethodDoesNotExist(): void
    {
        $request = new ServerRequest('GET', '/users');

        try {
            $this->resolver->resolveArguments($this->controller, 'nonExistentMethod', $request);
            self::fail('Expected InvalidArgumentException was not thrown.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('Action method Tests\Unit\Presentation\Routing\SampleActionController::nonExistentMethod() does not exist', $e->getMessage());
            self::assertInstanceOf(ReflectionException::class, $e->getPrevious());
        }
    }

    public function testThrowsInvalidArgumentExceptionWhenBackedEnumValueIsInvalid(): void
    {
        $request = new ServerRequest('GET', '/items')->withAttribute('status', 'invalid-status');

        try {
            $this->resolver->resolveArguments($this->controller, 'backedEnumParam', $request);
            self::fail('Expected InvalidArgumentException was not thrown.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString("Invalid value 'invalid-status' for enum parameter of type Tests\\Unit\\Presentation\\Routing\\StatusEnum", $e->getMessage());
            self::assertInstanceOf(ValueError::class, $e->getPrevious());
        }
    }

    public function testResolvesKebabCaseAndSnakeCaseAttributesToCamelCaseParameters(): void
    {
        // 1. Kebab-case attribute {api-key} matching $apiKey, snake_case {user_id} matching $userId
        $request = new ServerRequest('GET', '/test')
            ->withAttribute('api-key', 'secret-key-123')
            ->withAttribute('user_id', '42');

        $args = $this->resolver->resolveArguments($this->controller, 'camelCaseAction', $request);

        self::assertSame(['secret-key-123', 42], $args);

        // 2. Snake_case attribute {api_key} matching $apiKey, kebab-case {user-id} matching $userId
        $request2 = new ServerRequest('GET', '/test')
            ->withAttribute('api_key', 'secret-key-456')
            ->withAttribute('user-id', '99');

        $args2 = $this->resolver->resolveArguments($this->controller, 'camelCaseAction', $request2);

        self::assertSame(['secret-key-456', 99], $args2);
    }

    public function testThrowsInvalidArgumentExceptionWhenIntParamReceivesInvalidString(): void
    {
        $request = new ServerRequest('GET', '/users/abc')->withAttribute('id', 'not-a-number');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Invalid value 'not-a-number' for parameter \$id for parameter of type int.");

        $this->resolver->resolveArguments($this->controller, 'typedRouteParam', $request);
    }

    public function testThrowsInvalidArgumentExceptionWhenFloatParamReceivesInvalidString(): void
    {
        $request = new ServerRequest('GET', '/items')
            ->withAttribute('id', 1)
            ->withAttribute('slug', 'test')
            ->withAttribute('score', 'not-a-float')
            ->withAttribute('active', true);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Invalid value 'not-a-float' for parameter \$score for parameter of type float.");

        $this->resolver->resolveArguments($this->controller, 'multipleTypedParams', $request);
    }

    public function testThrowsInvalidArgumentExceptionWhenBoolParamReceivesInvalidString(): void
    {
        $request = new ServerRequest('GET', '/items')
            ->withAttribute('id', 1)
            ->withAttribute('slug', 'test')
            ->withAttribute('score', 10.5)
            ->withAttribute('active', 'not-a-bool');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Invalid value 'not-a-bool' for parameter \$active for parameter of type bool.");

        $this->resolver->resolveArguments($this->controller, 'multipleTypedParams', $request);
    }

    public function testThrowsInvalidArgumentExceptionWhenStringParamReceivesArray(): void
    {
        $request = new ServerRequest('GET', '/items')
            ->withAttribute('id', 1)
            ->withAttribute('slug', ['invalid-array-slug'])
            ->withAttribute('score', 10.5)
            ->withAttribute('active', true);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Invalid value of type 'array' for parameter \$slug for parameter of type string.");

        $this->resolver->resolveArguments($this->controller, 'multipleTypedParams', $request);
    }

    public function testThrowsInvalidArgumentExceptionWhenArrayParamReceivesScalar(): void
    {
        $request = new ServerRequest('GET', '/test')->withAttribute('items', 'scalar-value');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Invalid value of type 'string' for parameter \$items for parameter of type array.");

        $this->resolver->resolveArguments($this->controller, 'arrayParam', $request);
    }
}
