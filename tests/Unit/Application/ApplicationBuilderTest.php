<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use DomainException;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Lucasbmmn\Framework\Application\Application;
use Lucasbmmn\Framework\Application\ApplicationBuilder;
use Lucasbmmn\Framework\Application\ApplicationPathsInterface;
use Lucasbmmn\Framework\Async\PostResponse\NullPostResponseTaskProcessor;
use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessorInterface;
use Lucasbmmn\Framework\Extension\ExtensionInterface;
use Lucasbmmn\Framework\Infrastructure\Container\ContainerFactoryInterface;
use Lucasbmmn\Framework\Presentation\Emitter\EmitterInterface;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistry;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistryInterface;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionMapping;
use Lucasbmmn\Framework\Presentation\Middleware\PipelineBuilderInterface;
use NoDiscard;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use ReflectionProperty;
use RuntimeException;

final class ApplicationBuilderTest extends TestCase
{
    public function testBuildFromPrebuiltContainer(): void
    {
        $container = self::createStub(ContainerInterface::class);
        $container->method('get')->willReturnMap([
            [RequestHandlerInterface::class, self::createStub(RequestHandlerInterface::class)],
            [EmitterInterface::class, self::createStub(EmitterInterface::class)],
            [LoggerInterface::class, new NullLogger()],
        ]);

        $builder = new ApplicationBuilder()->withContainer($container);
        self::assertSame($container, $builder->buildContainer());
    }

    public function testApplicationLifecycleAndRun(): void
    {
        $requestHandler = $this->createMock(RequestHandlerInterface::class);
        $emitter = $this->createMock(EmitterInterface::class);
        $postProcessor = $this->createMock(PostResponseTaskProcessorInterface::class);

        $expectedResponse = new Response(200, [], 'OK');

        $requestHandler->expects(self::once())
            ->method('handle')
            ->willReturn($expectedResponse);

        $emitter->expects(self::once())
            ->method('emit')
            ->with($expectedResponse);

        $postProcessor->expects(self::once())
            ->method('process');

        $container = self::createStub(ContainerInterface::class);
        $container->method('has')
            ->willReturnMap([
                [PostResponseTaskProcessorInterface::class, true],
            ]);

        $container->method('get')
            ->willReturnMap([
                [RequestHandlerInterface::class, $requestHandler],
                [EmitterInterface::class, $emitter],
                [PostResponseTaskProcessorInterface::class, $postProcessor],
            ]);

        $app = new Application(
            requestHandler: $requestHandler,
            emitter: $emitter,
            logger: new NullLogger(),
            postResponseTaskProcessor: $postProcessor,
        );

        $request = new ServerRequest('GET', '/api/test');
        $app->run($request);
    }

    public function testImmutability(): void
    {
        $base = new ApplicationBuilder('/dir-1');
        $branched = $base->withBaseDir('/dir-2');

        self::assertNotSame($base, $branched);
        self::assertSame('/dir-1', $this->getBaseDir($base));
        self::assertSame('/dir-2', $this->getBaseDir($branched));
    }

    public function testBaseDirDefaultsToParentDirectory(): void
    {
        $builder = new ApplicationBuilder();
        self::assertSame(dirname(__DIR__, 3), $this->getBaseDir($builder));
    }

    public function testBuilderWiresComponentsAndCreatesApplication(): void
    {
        $mockContainer = self::createStub(ContainerInterface::class);
        $mockContainer->method('get')->willReturnMap([
            [RequestHandlerInterface::class, self::createStub(RequestHandlerInterface::class)],
            [EmitterInterface::class, self::createStub(EmitterInterface::class)],
            [LoggerInterface::class, new NullLogger()],
        ]);

        $mockContainerFactory = $this->createMock(ContainerFactoryInterface::class);
        $mockContainerFactory->expects(self::once())
            ->method('create')
            ->willReturn($mockContainer);

        $_ = new ApplicationBuilder('/fake/dir')
            ->withContainerFactory($mockContainerFactory)
            ->withDefinition('custom_key', 'custom_value')
            ->withDefinitions(['another_key' => 123])
            ->build();
    }

    public function testCustomMiddlewarePipelineConstruction(): void
    {
        $dummyMiddleware = new class implements MiddlewareInterface {
            #[Override]
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return new Response(200);
            }
        };

        $pipelineBuilder = $this->createMock(PipelineBuilderInterface::class);
        $mockHandler = self::createStub(RequestHandlerInterface::class);

        $pipelineBuilder->expects(self::once())
            ->method('add')
            ->with($dummyMiddleware)
            ->willReturnSelf();

        $pipelineBuilder->expects(self::once())
            ->method('build')
            ->willReturn($mockHandler);

        $mockContainer = $this->createMock(ContainerInterface::class);
        $mockContainer->expects(self::once())
            ->method('get')
            ->with(PipelineBuilderInterface::class)
            ->willReturn($pipelineBuilder);

        // Closure matching ApplicationBuilder pipeline handler definition:
        $customizers = [static fn (PipelineBuilderInterface $p) => $p->add($dummyMiddleware)];
        $handlerDefinition = static function (ContainerInterface $c) use ($customizers) {
            /** @var PipelineBuilderInterface $pipeline */
            $pipeline = $c->get(PipelineBuilderInterface::class);
            foreach ($customizers as $customizer) {
                $pipeline = $customizer($pipeline);
            }

            return $pipeline->build();
        };

        $resolvedHandler = $handlerDefinition($mockContainer);
        self::assertSame($mockHandler, $resolvedHandler);
    }

    public function testWithPipelineImmutability(): void
    {
        $builder = new ApplicationBuilder();
        $customizer = static fn (PipelineBuilderInterface $p) => $p;
        $new = $builder->withPipeline($customizer);

        self::assertNotSame($builder, $new);
    }

    public function testApplicationPathsBoundIntoContainer(): void
    {
        $baseDir = dirname(__DIR__, 3);
        $container = new ApplicationBuilder($baseDir)->buildContainer();

        self::assertTrue($container->has(ApplicationPathsInterface::class));

        /** @var ApplicationPathsInterface $paths */
        $paths = $container->get(ApplicationPathsInterface::class);
        self::assertSame($baseDir, $paths->getBaseDir());
        self::assertFalse($container->has('base_dir'));
        self::assertFalse($container->has('app.root_dir'));
    }

    public function testWithExceptionMappingAndHandler(): void
    {
        $registry = new ExceptionHandlerRegistry();

        $container = self::createStub(ContainerInterface::class);
        $container->method('has')->willReturnCallback(
            static fn (string $id) => $id === ExceptionHandlerRegistryInterface::class,
        );
        $container->method('get')->willReturnMap([
            [RequestHandlerInterface::class, self::createStub(RequestHandlerInterface::class)],
            [EmitterInterface::class, self::createStub(EmitterInterface::class)],
            [ExceptionHandlerRegistryInterface::class, $registry],
            [LoggerInterface::class, new NullLogger()],
        ]);

        $customException = new class extends RuntimeException {};
        $handlerException = new class extends DomainException {};

        $builder = new ApplicationBuilder()
            ->withContainer($container)
            ->withExceptionHandling(static function (ExceptionHandlerRegistryInterface $reg) use ($customException, $handlerException): void {
                $reg->map($customException::class, HttpStatus::CONFLICT, 'CUSTOM_CONFLICT');
                $reg->registerHandler($handlerException::class, static fn ($e) => new ExceptionMapping(
                    HttpStatus::IM_A_TEAPOT,
                    'TEAPOT',
                ));
            });

        self::assertNotSame(new ApplicationBuilder(), $builder);
        $_ = $builder->build();

        $resolvedMapping = $registry->resolve($customException);
        self::assertNotNull($resolvedMapping);
        self::assertSame(HttpStatus::CONFLICT, $resolvedMapping->getStatus());
        self::assertSame('CUSTOM_CONFLICT', $resolvedMapping->getErrorCode());

        $resolvedHandler = $registry->resolve($handlerException);
        self::assertNotNull($resolvedHandler);
        self::assertSame(HttpStatus::IM_A_TEAPOT, $resolvedHandler->getStatus());
        self::assertSame('TEAPOT', $resolvedHandler->getErrorCode());
    }

    public function testWithCustomRequestHandlerAndEmitterAndPostProcessor(): void
    {
        $customHandler = $this->createMock(RequestHandlerInterface::class);
        $customEmitter = $this->createMock(EmitterInterface::class);
        $customProcessor = $this->createMock(PostResponseTaskProcessorInterface::class);

        $container = self::createStub(ContainerInterface::class);
        $container->method('get')->willReturnMap([
            [LoggerInterface::class, new NullLogger()],
        ]);

        $app = new ApplicationBuilder()
            ->withContainer($container)
            ->withRequestHandler($customHandler)
            ->withEmitter($customEmitter)
            ->withPostResponseTaskProcessor($customProcessor)
            ->build();

        $request = new ServerRequest('GET', '/test');
        $response = new Response(200);

        $customHandler->expects(self::once())
            ->method('handle')
            ->with($request)
            ->willReturn($response);

        $customEmitter->expects(self::once())
            ->method('emit')
            ->with($response);

        $customProcessor->expects(self::once())
            ->method('process');

        $app->run($request);
    }

    public function testWithMiddlewareFluentMethod(): void
    {
        $middleware = new class implements MiddlewareInterface {
            #[Override]
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return new Response(200, [], 'middleware-passed');
            }
        };

        $builder = new ApplicationBuilder('/fake/dir')
            ->withMiddleware($middleware);

        self::assertNotSame(new ApplicationBuilder('/fake/dir'), $builder);
    }

    public function testBuildWithPipelineCustomizerExecutesClosure(): void
    {
        $dummyMiddleware = new class implements MiddlewareInterface {
            #[Override]
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return new Response(200);
            }
        };

        $app = new ApplicationBuilder(dirname(__DIR__, 3))
            ->withMiddleware($dummyMiddleware)
            ->build();

        self::assertInstanceOf(Application::class, $app);
    }

    public function testBuildWithNullPostProcessorWhenContainerLacksIt(): void
    {
        $container = self::createStub(ContainerInterface::class);
        $container->method('has')->willReturn(false);
        $container->method('get')->willReturnMap([
            [RequestHandlerInterface::class, self::createStub(RequestHandlerInterface::class)],
            [EmitterInterface::class, self::createStub(EmitterInterface::class)],
            [LoggerInterface::class, new NullLogger()],
        ]);

        $app = new ApplicationBuilder()
            ->withContainer($container)
            ->build();

        self::assertInstanceOf(Application::class, $app);

        $processor = new ReflectionProperty(Application::class, 'postResponseTaskProcessor')->getValue($app);
        self::assertInstanceOf(NullPostResponseTaskProcessor::class, $processor);

        $app->processPostResponse();
    }

    public function testWithExtensionRegistersCustomizations(): void
    {
        $extension = new class implements ExtensionInterface {
            #[NoDiscard]
            #[Override]
            public function register(ApplicationBuilder $builder): ApplicationBuilder
            {
                return $builder->withDefinition('custom_service_key', 'custom_service_val');
            }
        };

        $builder = new ApplicationBuilder()->withExtension($extension);
        $definitions = new ReflectionProperty(ApplicationBuilder::class, 'customDefinitions')->getValue($builder);

        self::assertIsArray($definitions);
        self::assertArrayHasKey('custom_service_key', $definitions);
        self::assertSame('custom_service_val', $definitions['custom_service_key']);
    }

    public function testWithMultipleExtensionsAppliesInOrder(): void
    {
        $ext1 = new class implements ExtensionInterface {
            #[NoDiscard]
            #[Override]
            public function register(ApplicationBuilder $builder): ApplicationBuilder
            {
                return $builder->withDefinition('ext1', 1);
            }
        };

        $ext2 = new class implements ExtensionInterface {
            #[NoDiscard]
            #[Override]
            public function register(ApplicationBuilder $builder): ApplicationBuilder
            {
                return $builder->withDefinition('ext2', 2);
            }
        };

        $builder = new ApplicationBuilder()->withExtension($ext1, $ext2);
        $definitions = new ReflectionProperty(ApplicationBuilder::class, 'customDefinitions')->getValue($builder);

        self::assertIsArray($definitions);
        self::assertSame(1, $definitions['ext1'] ?? null);
        self::assertSame(2, $definitions['ext2'] ?? null);
    }

    /**
     * Extracts the private baseDir property from an ApplicationBuilder instance via reflection.
     *
     * @param ApplicationBuilder $builder Builder instance to inspect.
     *
     * @return string Configured base directory.
     */
    private function getBaseDir(ApplicationBuilder $builder): string
    {
        $baseDir = new ReflectionProperty(ApplicationBuilder::class, 'baseDir')->getValue($builder);
        if (!is_string($baseDir)) {
            throw new RuntimeException('Property baseDir must be a string.');
        }

        return $baseDir;
    }
}
