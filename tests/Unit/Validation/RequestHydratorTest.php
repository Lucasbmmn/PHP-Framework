<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Validation\Attribute\NotBlank;
use Lucasbmmn\Framework\Validation\Attribute\NotNull;
use Lucasbmmn\Framework\Validation\Exception\ValidationException;
use Lucasbmmn\Framework\Validation\RequestHydrator;
use Lucasbmmn\Framework\Validation\Validator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TestConstructorDto
{
    public function __construct(
        #[NotBlank]
        public string $title,
        #[NotNull]
        public ?int $count = null,
    ) {}
}

final class TestArrayParamDto
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        public array $tags = [],
    ) {}
}

final class TestFactoryMethodDto
{
    public function __construct(
        #[NotBlank]
        public string $name,
        public string $source,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: is_string($data['name'] ?? null) ? $data['name'] : '',
            source: is_string($data['source'] ?? null) ? $data['source'] : 'default_source',
        );
    }
}

final class TestNoConstructorDto
{
    public string $type = 'generic';
}

final class TestWithDefaultsDto
{
    public function __construct(
        #[NotBlank]
        public string $title,
        public ?int $count = 99,
        public ?string $description = null,
    ) {}
}

final class RequestHydratorTest extends TestCase
{
    private RequestHydrator $hydrator;

    #[Override]
    protected function setUp(): void
    {
        $validator = new Validator();
        $this->hydrator = new RequestHydrator($validator);
    }

    #[DataProvider('queryParamsMethodsProvider')]
    public function testHydrateFromQueryParamMethods(string $method): void
    {
        $request = new ServerRequest($method, '/items')
            ->withQueryParams(['title' => 'Query Item', 'count' => 5]);

        $dto = $this->hydrator->hydrateAndValidate($request, TestConstructorDto::class);

        self::assertSame('Query Item', $dto->title);
        self::assertSame(5, $dto->count);
    }

    public static function queryParamsMethodsProvider(): iterable
    {
        return [
            'GET request' => ['GET'],
            'DELETE request' => ['DELETE'],
        ];
    }

    #[DataProvider('bodyMethodsProvider')]
    public function testHydrateFromBodyMethods(string $method): void
    {
        $request = new ServerRequest($method, '/items')
            ->withParsedBody(['title' => 'Body Item', 'count' => 10]);

        $dto = $this->hydrator->hydrateAndValidate($request, TestConstructorDto::class);

        self::assertSame('Body Item', $dto->title);
        self::assertSame(10, $dto->count);
    }

    public static function bodyMethodsProvider(): iterable
    {
        return [
            'POST request' => ['POST'],
            'PUT request' => ['PUT'],
            'PATCH request' => ['PATCH'],
        ];
    }

    public function testHydrateMergesBodyAndQueryParamsOnPost(): void
    {
        $request = new ServerRequest('POST', '/items')
            ->withQueryParams(['count' => 99])
            ->withParsedBody(['title' => 'Merged Item']);

        $dto = $this->hydrator->hydrateAndValidate($request, TestConstructorDto::class);

        self::assertSame('Merged Item', $dto->title);
        self::assertSame(99, $dto->count);
    }

    public function testHydrateIgnoresExtraneousParametersInRequest(): void
    {
        $request = new ServerRequest('POST', '/items')
            ->withQueryParams(['extra_query_param' => 'unexpected', 'page' => '1'])
            ->withParsedBody([
                'title' => 'Valid Title',
                'count' => 42,
                'unknown_body_field' => 'should_be_ignored',
                'nested' => ['data' => 123],
            ]);

        $dto = $this->hydrator->hydrateAndValidate($request, TestConstructorDto::class);

        self::assertSame('Valid Title', $dto->title);
        self::assertSame(42, $dto->count);
    }

    public function testHydrateDtoWithDefaultValuesWhenParamOmitted(): void
    {
        $request = new ServerRequest('POST', '/items')
            ->withParsedBody(['title' => 'Only Title Provided']);

        $dto = $this->hydrator->hydrateAndValidate($request, TestWithDefaultsDto::class);

        self::assertSame('Only Title Provided', $dto->title);
        self::assertSame(99, $dto->count);
        self::assertNull($dto->description);
    }

    public function testHydrateDtoWithoutConstructor(): void
    {
        $request = new ServerRequest('GET', '/generic')
            ->withQueryParams(['extra' => 'ignored']);

        $dto = $this->hydrator->hydrateAndValidate($request, TestNoConstructorDto::class);

        self::assertSame('generic', $dto->type);
    }

    public function testHydrateUsingStaticFromArrayMethod(): void
    {
        $request = new ServerRequest('POST', '/entities')
            ->withParsedBody(['name' => 'Entity from factory', 'source' => 'custom']);

        $dto = $this->hydrator->hydrateAndValidate($request, TestFactoryMethodDto::class);

        self::assertSame('Entity from factory', $dto->name);
        self::assertSame('custom', $dto->source);
    }

    public function testHydrateThrowsValidationExceptionOnInvalidPayload(): void
    {
        $request = new ServerRequest('POST', '/items')
            ->withParsedBody(['title' => '', 'count' => null]);

        $this->expectException(ValidationException::class);

        try {
            $this->hydrator->hydrateAndValidate($request, TestConstructorDto::class);
        } catch (ValidationException $e) {
            $violations = $e->getViolations();
            self::assertArrayHasKey('title', $violations);
            self::assertArrayHasKey('count', $violations);

            throw $e;
        }
    }

    public function testHydrateArrayDtoParam(): void
    {
        $request = new ServerRequest('GET', '/items')
            ->withQueryParams(['tags' => ['php', 'docker']]);

        $dto = $this->hydrator->hydrateAndValidate($request, TestArrayParamDto::class);

        self::assertSame(['php', 'docker'], $dto->tags);
    }

    public function testHydrateThrowsInvalidArgumentExceptionOnUnreflectableClass(): void
    {
        $request = new ServerRequest('GET', '/items');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Cannot reflect DTO class 'NonExistentClass\\Foo': Class \"NonExistentClass\\Foo\" does not exist");

        // @phpstan-ignore argument.type (Testing invalid class-string resolution)
        $this->hydrator->hydrateAndValidate($request, 'NonExistentClass\Foo');
    }
}
