<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use InvalidArgumentException;
use Lucasbmmn\Framework\Presentation\Middleware\MiddlewareResolverInterface;
use Lucasbmmn\Framework\Presentation\Middleware\PipelineBuilder;
use Lucasbmmn\Framework\Presentation\Middleware\RequestHandler;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class PipelineStepMiddlewareA implements MiddlewareInterface
{
    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        return $response->withAddedHeader('X-Order', 'A');
    }
}

final class PipelineStepMiddlewareB implements MiddlewareInterface
{
    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        return $response->withAddedHeader('X-Order', 'B');
    }
}

final class PipelineStepMiddlewareC implements MiddlewareInterface
{
    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        return $response->withAddedHeader('X-Order', 'C');
    }
}

final class PipelineBuilderTest extends TestCase
{
    public function testBuildAndExecutePipeline(): void
    {
        $resolver = self::createStub(MiddlewareResolverInterface::class);
        $resolver->method('resolve')
            ->willReturnMap([
                [PipelineStepMiddlewareA::class, new PipelineStepMiddlewareA()],
                [PipelineStepMiddlewareB::class, new PipelineStepMiddlewareB()],
            ]);

        $fallbackHandler = $this->createMock(RequestHandlerInterface::class);
        $fallbackHandler->expects(self::once())
            ->method('handle')
            ->willReturn(new Response(200, [], 'Core'));

        $builder = new PipelineBuilder($fallbackHandler, $resolver)
            ->add(PipelineStepMiddlewareA::class)
            ->pipe(PipelineStepMiddlewareB::class);

        $handler = $builder->build();
        self::assertInstanceOf(RequestHandler::class, $handler);

        $response = $handler->handle(new ServerRequest('GET', '/test'));
        self::assertSame(200, $response->getStatusCode());
        // Middleware execution wraps outside-in, so responses bubble up: B then A
        self::assertSame(['B', 'A'], $response->getHeader('X-Order'));
    }

    public function testWithMiddlewareResolver(): void
    {
        $fallbackHandler = self::createStub(RequestHandlerInterface::class);
        $resolverA = self::createStub(MiddlewareResolverInterface::class);
        $resolverB = self::createStub(MiddlewareResolverInterface::class);
        $base = new PipelineBuilder($fallbackHandler, $resolverA);
        $updated = $base->withMiddlewareResolver($resolverB);

        self::assertNotSame($base, $updated);
    }

    public function testOrderingManipulations(): void
    {
        $builder = $this->createBuilder()
            ->add(PipelineStepMiddlewareA::class)
            ->add(PipelineStepMiddlewareC::class)
            ->insertBefore(PipelineStepMiddlewareC::class, PipelineStepMiddlewareB::class);

        self::assertSame([
            PipelineStepMiddlewareA::class,
            PipelineStepMiddlewareB::class,
            PipelineStepMiddlewareC::class,
        ], $builder->getMiddlewares());

        $builder = $builder->remove(PipelineStepMiddlewareB::class);
        self::assertSame([
            PipelineStepMiddlewareA::class,
            PipelineStepMiddlewareC::class,
        ], $builder->getMiddlewares());

        self::assertTrue($builder->has(PipelineStepMiddlewareA::class));
        self::assertFalse($builder->has(PipelineStepMiddlewareB::class));

        $builder = $builder->prepend(PipelineStepMiddlewareB::class);
        self::assertSame([
            PipelineStepMiddlewareB::class,
            PipelineStepMiddlewareA::class,
            PipelineStepMiddlewareC::class,
        ], $builder->getMiddlewares());

        $builder = $builder->insertAfter(PipelineStepMiddlewareB::class, new PipelineStepMiddlewareB());
        self::assertCount(4, $builder->getMiddlewares());
    }

    public function testAddIfCondition(): void
    {
        $builder = $this->createBuilder()
            ->addIf(true, PipelineStepMiddlewareA::class)
            ->addIf(false, PipelineStepMiddlewareB::class);

        self::assertSame([PipelineStepMiddlewareA::class], $builder->getMiddlewares());
    }

    public function testImmutability(): void
    {
        $base = $this->createBuilder();
        $branchA = $base->add(PipelineStepMiddlewareA::class);
        $branchB = $base->add(PipelineStepMiddlewareB::class);

        self::assertNotSame($base, $branchA);
        self::assertNotSame($base, $branchB);
        self::assertNotSame($branchA, $branchB);
        self::assertSame([], $base->getMiddlewares());
        self::assertSame([PipelineStepMiddlewareA::class], $branchA->getMiddlewares());
        self::assertSame([PipelineStepMiddlewareB::class], $branchB->getMiddlewares());
    }

    public function testInvalidMiddlewareClassThrowsException(): void
    {
        $builder = $this->createBuilder();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Middleware class 'InvalidClass' must exist and implement " . MiddlewareInterface::class . '.');

        // @phpstan-ignore argument.type (Testing invalid class-string resolution)
        (void) $builder->add('InvalidClass');
    }

    public function testInsertBeforeAndAfterWhenTargetNotFoundAppends(): void
    {
        $builder = $this->createBuilder()
            ->add(PipelineStepMiddlewareA::class)
            ->insertBefore(PipelineStepMiddlewareC::class, PipelineStepMiddlewareB::class)
            // @phpstan-ignore argument.type (Testing non-existent target middleware)
            ->insertAfter('NonExistentMiddleware', PipelineStepMiddlewareC::class);

        self::assertSame([
            PipelineStepMiddlewareA::class,
            PipelineStepMiddlewareB::class,
            PipelineStepMiddlewareC::class,
        ], $builder->getMiddlewares());
    }

    public function testWithFallbackHandlerAndResolver(): void
    {
        $base = $this->createBuilder();
        $fallback = self::createStub(RequestHandlerInterface::class);
        $resolver = self::createStub(MiddlewareResolverInterface::class);

        $branched = $base->withFallbackHandler($fallback)
            ->withMiddlewareResolver($resolver);

        self::assertNotSame($base, $branched);
    }

    /**
     * Instantiates a new PipelineBuilder configured with stub handlers for testing.
     *
     * @return PipelineBuilder Initialized builder instance.
     */
    private function createBuilder(): PipelineBuilder
    {
        return new PipelineBuilder(
            fallbackHandler: self::createStub(RequestHandlerInterface::class),
            middlewareResolver: self::createStub(MiddlewareResolverInterface::class),
        );
    }
}
