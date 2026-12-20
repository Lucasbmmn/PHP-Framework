<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Application;

use Lucasbmmn\Framework\Async\PostResponse\PostResponseTaskProcessorInterface;
use Lucasbmmn\Framework\Extension\ExtensionInterface;
use Lucasbmmn\Framework\Infrastructure\Container\ContainerFactoryInterface;
use Lucasbmmn\Framework\Presentation\Emitter\EmitterInterface;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistryInterface;
use Lucasbmmn\Framework\Presentation\Middleware\PipelineBuilderInterface;
use NoDiscard;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Builder contract for configuring and instantiating an Application kernel.
 *
 * Allows configuring the project base directory, dependency injection container,
 * custom definitions, middleware pipeline, emitter, and background task processor.
 */
interface ApplicationBuilderInterface
{
    /**
     * Sets the application root base directory.
     *
     * @param string $baseDir Absolute path to the application base directory.
     */
    #[NoDiscard]
    public function withBaseDir(string $baseDir): self;

    /**
     * Sets a custom root request handler, overriding the default pipeline.
     *
     * @param RequestHandlerInterface $requestHandler Custom request handler instance.
     */
    #[NoDiscard]
    public function withRequestHandler(RequestHandlerInterface $requestHandler): self;

    /**
     * Sets a custom HTTP response emitter.
     *
     * @param EmitterInterface $emitter Custom response emitter instance.
     */
    #[NoDiscard]
    public function withEmitter(EmitterInterface $emitter): self;

    /**
     * Sets a processor for deferred background tasks executed after response emission.
     *
     * @param PostResponseTaskProcessorInterface $processor Background task processor instance.
     */
    #[NoDiscard]
    public function withPostResponseTaskProcessor(PostResponseTaskProcessorInterface $processor): self;

    /**
     * Sets a custom container factory for creating the PSR-11 container.
     *
     * @param ContainerFactoryInterface $containerFactory Container factory instance.
     */
    #[NoDiscard]
    public function withContainerFactory(ContainerFactoryInterface $containerFactory): self;

    /**
     * Directly injects a pre-built PSR-11 dependency injection container.
     *
     * @param ContainerInterface $container Configured container instance.
     */
    #[NoDiscard]
    public function withContainer(ContainerInterface $container): self;

    /**
     * Registers a single service or parameter definition into the container.
     *
     * @param string $id         Service identifier or parameter name.
     * @param mixed  $definition Service definition, factory callable, or value.
     */
    #[NoDiscard]
    public function withDefinition(string $id, mixed $definition): self;

    /**
     * Registers multiple service or parameter definitions into the container.
     *
     * @param array<string, mixed> $definitions Key-value pairs of service definitions.
     */
    #[NoDiscard]
    public function withDefinitions(array $definitions): self;

    /**
     * Appends a pipeline customization callback to configure the middleware pipeline.
     *
     * @param callable(PipelineBuilderInterface): PipelineBuilderInterface $customizer Closure modifying the pipeline builder.
     */
    #[NoDiscard]
    public function withPipeline(callable $customizer): self;

    /**
     * Appends a middleware class or instance to the request processing pipeline.
     *
     * @param class-string<MiddlewareInterface>|MiddlewareInterface $middleware Middleware class-string or instance.
     */
    #[NoDiscard]
    public function withMiddleware(MiddlewareInterface|string $middleware): self;

    /**
     * Appends an exception handling customization callback to configure the exception handler registry.
     *
     * @param callable(ExceptionHandlerRegistryInterface): void $customizer Closure configuring the exception handler registry.
     */
    #[NoDiscard]
    public function withExceptionHandling(callable $customizer): self;

    /**
     * Applies one or more modular extensions to configure the application builder.
     *
     * @param ExtensionInterface ...$extensions Extension instances to apply.
     */
    #[NoDiscard]
    public function withExtension(ExtensionInterface ...$extensions): self;

    /**
     * Builds and returns the configured PSR-11 dependency injection container instance.
     *
     * @return ContainerInterface The assembled dependency injection container.
     */
    #[NoDiscard]
    public function buildContainer(): ContainerInterface;

    /**
     * Builds and returns the configured Application instance.
     *
     * @return ApplicationInterface The assembled application kernel.
     */
    #[NoDiscard]
    public function build(): ApplicationInterface;
}
