<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Routing;

use Exception;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Presentation\Routing\ContainerControllerResolver;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use stdClass;

final class ContainerControllerResolverTest extends TestCase
{
    public function testResolvesControllerViaContainer(): void
    {
        $controller = new stdClass();
        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('get')
            ->with(stdClass::class)
            ->willReturn($controller);

        $resolver = new ContainerControllerResolver($container);

        self::assertSame($controller, $resolver->resolve(stdClass::class));
    }

    public function testThrowsLogicExceptionWhenContainerThrowsException(): void
    {
        $containerException = new class('Container failure') extends Exception implements ContainerExceptionInterface {};

        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('get')
            ->with('NonExistentController')
            ->willThrowException($containerException);

        $resolver = new ContainerControllerResolver($container);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs("Failed to resolve controller 'NonExistentController' from container.");

        // @phpstan-ignore argument.type (Testing invalid class-string resolution)
        $resolver->resolve('NonExistentController');
    }

    public function testThrowsLogicExceptionWhenResolvedValueIsNotObject(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::once())
            ->method('get')
            ->with('InvalidController')
            ->willReturn('string_not_object');

        $resolver = new ContainerControllerResolver($container);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs("Resolved controller 'InvalidController' is not an object.");

        // @phpstan-ignore argument.type (Testing invalid class-string resolution)
        $resolver->resolve('InvalidController');
    }
}
