<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\View\Renderer;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Presentation\View\Property\ViewProperties;
use Lucasbmmn\Framework\Presentation\View\Renderer\ViewRendererEngineInterface;
use Lucasbmmn\Framework\Presentation\View\Renderer\ViewRendererRegistry;
use PHPUnit\Framework\TestCase;

final class ViewRendererRegistryTest extends TestCase
{
    public function testRendersUsingMatchingEngine(): void
    {
        $engine = $this->createMock(ViewRendererEngineInterface::class);
        $engine->expects(self::once())
            ->method('supports')
            ->with('smarty')
            ->willReturn(true);
        $engine->expects(self::once())
            ->method('render')
            ->with('home.tpl', ['name' => 'World'])
            ->willReturn('<h1>Hello World</h1>');

        $viewProperties = new ViewProperties();
        $registry = new ViewRendererRegistry([$engine], $viewProperties);
        $output = $registry->render('home.tpl', ['name' => 'World'], 'smarty');

        self::assertSame('<h1>Hello World</h1>', $output);
    }

    public function testRendersUsingDefaultEngineWhenNoneSpecified(): void
    {
        $engine = $this->createMock(ViewRendererEngineInterface::class);
        $engine->expects(self::once())
            ->method('supports')
            ->with('smarty')
            ->willReturn(true);
        $engine->expects(self::once())
            ->method('render')
            ->with('default.tpl', null)
            ->willReturn('<p>Default</p>');

        $viewProperties = new ViewProperties();
        $registry = new ViewRendererRegistry([$engine], $viewProperties);
        $output = $registry->render('default.tpl');

        self::assertSame('<p>Default</p>', $output);
    }

    public function testRendersUsingCustomConfiguredDefaultEngine(): void
    {
        $engine = $this->createMock(ViewRendererEngineInterface::class);
        $engine->expects(self::once())
            ->method('supports')
            ->with('twig')
            ->willReturn(true);
        $engine->expects(self::once())
            ->method('render')
            ->with('home.twig', null)
            ->willReturn('<p>Twig</p>');

        $viewProperties = new ViewProperties(defaultEngine: 'twig');
        $registry = new ViewRendererRegistry([$engine], $viewProperties);
        $output = $registry->render('home.twig');

        self::assertSame('<p>Twig</p>', $output);
    }

    public function testThrowsLogicExceptionWhenDefaultEngineDoesNotMatch(): void
    {
        $engine = $this->createMock(ViewRendererEngineInterface::class);
        $engine->expects(self::once())
            ->method('supports')
            ->with('smarty') // Configured default
            ->willReturn(false);

        // Default engine is 'smarty', but our single registered engine does not support 'smarty'
        $viewProperties = new ViewProperties(defaultEngine: 'smarty');
        $registry = new ViewRendererRegistry([$engine], $viewProperties);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs("No view renderer engine registered for default engine 'smarty'.");

        $registry->render('custom.tpl');
    }

    public function testThrowsInvalidArgumentExceptionWhenRequestedEngineUnsupported(): void
    {
        $engine = $this->createMock(ViewRendererEngineInterface::class);
        $engine->expects(self::once())
            ->method('supports')
            ->with('blade')
            ->willReturn(false);

        $viewProperties = new ViewProperties();
        $registry = new ViewRendererRegistry([$engine], $viewProperties);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Unsupported view renderer engine 'blade'.");

        $registry->render('home.blade.php', [], 'blade');
    }

    public function testThrowsLogicExceptionWhenNoEnginesRegistered(): void
    {
        $viewProperties = new ViewProperties(defaultEngine: 'smarty');
        $registry = new ViewRendererRegistry([], $viewProperties);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('No view renderer engines registered in registry.');

        $registry->render('home.tpl');
    }

    public function testGetEngineThrowsLogicExceptionWhenNoEnginesRegistered(): void
    {
        $viewProperties = new ViewProperties();
        $registry = new ViewRendererRegistry([], $viewProperties);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('No view renderer engines registered in registry.');

        $registry->getEngine('smarty');
    }
}
