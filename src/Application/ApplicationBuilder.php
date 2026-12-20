<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Application;

use Lucasbmmn\Framework\Async\PostResponse\NullPostResponseTaskProcessor;
use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessorInterface;
use Lucasbmmn\Framework\Extension\ExtensionInterface;
use Lucasbmmn\Framework\Infrastructure\Config\ConfigFactory;
use Lucasbmmn\Framework\Infrastructure\Container\ContainerFactory;
use Lucasbmmn\Framework\Infrastructure\Container\ContainerFactoryInterface;
use Lucasbmmn\Framework\Infrastructure\Container\ModuleDefinitionScanner;
use Lucasbmmn\Framework\Infrastructure\Logging\Handler\FatalShutdownHandlerInterface;
use Lucasbmmn\Framework\Presentation\Emitter\EmitterInterface;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistryInterface;
use Lucasbmmn\Framework\Presentation\Middleware\PipelineBuilderInterface;
use Lucasbmmn\Framework\Property\ConfigPathResolver;
use Lucasbmmn\Framework\Property\PropertyHydrator;
use Lucasbmmn\Framework\Property\PropertyScanner;
use Lucasbmmn\Framework\Property\PropertyValueCaster;
use Lucasbmmn\Framework\Util\Path;
use NoDiscard;
use Override;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Immutable builder that configures and instantiates the application kernel.
 *
 * Manages service definitions, middleware pipeline customizations, and container
 * factory defaults before constructing the Application instance.
 */
final readonly class ApplicationBuilder implements ApplicationBuilderInterface
{
    private string $baseDir;
    private ?RequestHandlerInterface $requestHandler;
    private ?EmitterInterface $emitter;
    private ?PostResponseTaskProcessorInterface $postProcessor;
    private ?ContainerFactoryInterface $containerFactory;
    private ?ContainerInterface $container;

    /** @var array<string, mixed> */
    private array $customDefinitions;

    /** @var list<callable(PipelineBuilderInterface): PipelineBuilderInterface> */
    private array $pipelineCustomizers;

    /** @var list<callable(ExceptionHandlerRegistryInterface): void> */
    private array $exceptionCustomizers;

    /**
     * @param string|null $baseDir Application root directory; if null, auto-detected from vendor location or project root.
     */
    public function __construct(
        ?string $baseDir = null,
    ) {
        $this->baseDir = $baseDir ?? self::detectBaseDir();
        $this->requestHandler = null;
        $this->emitter = null;
        $this->postProcessor = null;
        $this->containerFactory = null;
        $this->container = null;
        $this->customDefinitions = [];
        $this->pipelineCustomizers = [];
        $this->exceptionCustomizers = [];
    }

    #[Override]
    #[NoDiscard]
    public function withBaseDir(string $baseDir): self
    {
        return clone ($this, ['baseDir' => $baseDir]);
    }

    #[Override]
    #[NoDiscard]
    public function withRequestHandler(RequestHandlerInterface $requestHandler): self
    {
        return clone ($this, ['requestHandler' => $requestHandler]);
    }

    #[Override]
    #[NoDiscard]
    public function withEmitter(EmitterInterface $emitter): self
    {
        return clone ($this, ['emitter' => $emitter]);
    }

    #[Override]
    #[NoDiscard]
    public function withPostResponseTaskProcessor(PostResponseTaskProcessorInterface $processor): self
    {
        return clone ($this, ['postProcessor' => $processor]);
    }

    #[Override]
    #[NoDiscard]
    public function withContainerFactory(ContainerFactoryInterface $containerFactory): self
    {
        return clone ($this, ['containerFactory' => $containerFactory]);
    }

    #[Override]
    #[NoDiscard]
    public function withContainer(ContainerInterface $container): self
    {
        return clone ($this, ['container' => $container]);
    }

    #[Override]
    #[NoDiscard]
    public function withDefinition(string $id, mixed $definition): self
    {
        $definitions = $this->customDefinitions;
        $definitions[$id] = $definition;

        return clone ($this, ['customDefinitions' => $definitions]);
    }

    #[Override]
    #[NoDiscard]
    public function withDefinitions(array $definitions): self
    {
        $merged = array_merge($this->customDefinitions, $definitions);

        return clone ($this, ['customDefinitions' => $merged]);
    }

    #[Override]
    #[NoDiscard]
    public function withPipeline(callable $customizer): self
    {
        $customizers = $this->pipelineCustomizers;
        $customizers[] = $customizer;

        return clone ($this, ['pipelineCustomizers' => $customizers]);
    }

    #[Override]
    #[NoDiscard]
    public function withMiddleware(MiddlewareInterface|string $middleware): self
    {
        return $this->withPipeline(static fn (PipelineBuilderInterface $pipeline) => $pipeline->add($middleware));
    }

    #[Override]
    #[NoDiscard]
    public function withExceptionHandling(callable $customizer): self
    {
        $customizers = $this->exceptionCustomizers;
        $customizers[] = $customizer;

        return clone ($this, ['exceptionCustomizers' => $customizers]);
    }

    #[Override]
    #[NoDiscard]
    public function withExtension(ExtensionInterface ...$extensions): self
    {
        $builder = $this;
        foreach ($extensions as $extension) {
            $builder = $extension->register($builder);
        }

        return $builder;
    }

    #[Override]
    #[NoDiscard]
    public function buildContainer(): ContainerInterface
    {
        $container = $this->container;

        // @phpstan-ignore identical.alwaysTrue (false positive: PHPStan does not track clone-with property overwrites on readonly properties)
        if ($container === null) {
            $additionalDefinitions = $this->customDefinitions;

            // @phpstan-ignore notIdentical.alwaysFalse (false positive: PHPStan does not track clone-with property overwrites on readonly properties)
            if ($this->pipelineCustomizers !== []) {
                $customizers = $this->pipelineCustomizers;
                $additionalDefinitions[RequestHandlerInterface::class] = static function (ContainerInterface $c) use ($customizers): RequestHandlerInterface {
                    /** @var PipelineBuilderInterface $pipeline */
                    $pipeline = $c->get(PipelineBuilderInterface::class);
                    foreach ($customizers as $customizer) {
                        /** @var PipelineBuilderInterface $pipeline */
                        $pipeline = $customizer($pipeline);
                    }

                    return $pipeline->build();
                };
            }

            $containerFactory = $this->containerFactory ?? $this->createDefaultContainerFactory($additionalDefinitions);
            $container = $containerFactory->create();
        }

        // @phpstan-ignore booleanAnd.alwaysFalse, notIdentical.alwaysFalse (false positive: PHPStan does not track clone-with property overwrites on readonly properties)
        if ($container->has(ExceptionHandlerRegistryInterface::class) && $this->exceptionCustomizers !== []) {
            /** @var ExceptionHandlerRegistryInterface $registry */
            $registry = $container->get(ExceptionHandlerRegistryInterface::class);
            foreach ($this->exceptionCustomizers as $customizer) {
                $customizer($registry);
            }
        }

        if ($container->has(FatalShutdownHandlerInterface::class)) {
            /** @var FatalShutdownHandlerInterface $shutdownHandler */
            $shutdownHandler = $container->get(FatalShutdownHandlerInterface::class);
            $shutdownHandler->register();
        }

        return $container;
    }

    #[Override]
    #[NoDiscard]
    public function build(): ApplicationInterface
    {
        $container = $this->buildContainer();

        /** @var RequestHandlerInterface $requestHandler */
        $requestHandler = $this->requestHandler ?? $container->get(RequestHandlerInterface::class);

        /** @var EmitterInterface $emitter */
        $emitter = $this->emitter ?? $container->get(EmitterInterface::class);

        /** @var PostResponseTaskProcessorInterface $postProcessor */
        $postProcessor = $this->postProcessor ?? (
            $container->has(PostResponseTaskProcessorInterface::class)
                ? $container->get(PostResponseTaskProcessorInterface::class)
                : new NullPostResponseTaskProcessor()
        );

        /** @var LoggerInterface $logger */
        $logger = $container->get(LoggerInterface::class);

        return new Application(
            requestHandler: $requestHandler,
            emitter: $emitter,
            logger: $logger,
            postResponseTaskProcessor: $postProcessor,
        );
    }

    /**
     * Resolves the application root directory.
     *
     * If the framework is installed as a Composer dependency inside a vendor/ folder,
     * this traverses upward until the directory above vendor/ containing composer.json is found.
     * Otherwise, falls back to the package project root (2 levels up from src).
     *
     * @return string Absolute path to the detected application root directory.
     */
    private static function detectBaseDir(): string
    {
        $current = __DIR__;

        while (($parent = dirname($current)) !== $current) {
            if (strcasecmp(basename($current), 'vendor') === 0 && file_exists(Path::resolve($parent, 'composer.json'))) {
                return $parent;
            }

            $current = $parent;
        }

        return dirname(__DIR__, 2);
    }

    /**
     * Creates the default container factory when none is explicitly provided.
     *
     * @param array<string, mixed> $additionalDefinitions Service definitions to register in the container.
     *
     * @return ContainerFactoryInterface Assembled default container factory instance.
     */
    private function createDefaultContainerFactory(array $additionalDefinitions): ContainerFactoryInterface
    {
        return new ContainerFactory(
            baseDir: $this->baseDir,
            configFactory: new ConfigFactory($this->baseDir),
            propertyScanner: new PropertyScanner(),
            propertyHydrator: new PropertyHydrator(
                new ConfigPathResolver(),
                new PropertyValueCaster(),
            ),
            moduleDefinitionScanner: new ModuleDefinitionScanner(),
            additionalDefinitions: $additionalDefinitions,
        );
    }
}
