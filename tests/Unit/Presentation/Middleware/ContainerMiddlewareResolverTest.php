<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Middleware;

use Exception;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Presentation\Middleware\ContainerMiddlewareResolver;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use stdClass;

final class ContainerMiddlewareResolverTest extends TestCase
{
    public function testReturnsExistingMiddlewareInstanceDirectly(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::never())->method('get');

        $middleware = new class implements MiddlewareInterface {
            #[Override]
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request);
            }
        };

        $resolver = new ContainerMiddlewareResolver($container);

        self::assertSame($middleware, $resolver->resolve($middleware));
    }

    public function testResolvesMiddlewareByClassNameViaContainer(): void
    {
        $middleware = new class implements MiddlewareInterface {
            #[Override]
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request);
            }
        };

        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('get')
            ->with($middleware::class)
            ->willReturn($middleware);

        $resolver = new ContainerMiddlewareResolver($container);

        self::assertSame($middleware, $resolver->resolve($middleware::class));
    }

    public function testThrowsLogicExceptionWhenContainerFailsToResolveMiddleware(): void
    {
        $containerException = new class extends Exception implements ContainerExceptionInterface {};
        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('get')
            ->with('NonExistentMiddleware')
            ->willThrowException($containerException);

        $resolver = new ContainerMiddlewareResolver($container);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs("Failed to resolve middleware 'NonExistentMiddleware' from container.");

        // @phpstan-ignore argument.type (Testing invalid class-string resolution)
        $resolver->resolve('NonExistentMiddleware');
    }

    public function testThrowsLogicExceptionWhenResolvedServiceIsNotMiddlewareInterface(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('get')
            ->with('stdClass')
            ->willReturn(new stdClass());

        $resolver = new ContainerMiddlewareResolver($container);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs("Service 'stdClass' resolved from container must implement " . MiddlewareInterface::class . '.');

        // @phpstan-ignore argument.type (Testing invalid class-string resolution)
        $resolver->resolve('stdClass');
    }
}
