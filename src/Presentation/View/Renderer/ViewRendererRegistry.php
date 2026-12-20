<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Renderer;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Presentation\View\Property\ViewProperties;
use Override;

/**
 * Registry of view rendering engines that dispatches rendering tasks to matching engine adapters.
 */
final readonly class ViewRendererRegistry implements ViewRendererInterface
{
    /** @var list<ViewRendererEngineInterface> */
    private array $engines;

    /**
     * @param iterable<ViewRendererEngineInterface> $engines        Collection of available view rendering engines.
     * @param ViewProperties                        $viewProperties View configuration properties.
     */
    public function __construct(
        iterable $engines,
        private ViewProperties $viewProperties,
    ) {
        $this->engines = array_values(is_array($engines) ? $engines : iterator_to_array($engines, false));
    }

    #[Override]
    public function render(string $template, mixed $data = null, ?string $engine = null): string
    {
        $rendererEngine = $this->resolveEngine($engine);

        return $rendererEngine->render($template, $data);
    }

    /**
     * Resolves the matching view engine or throws if unsupported.
     *
     * @param string $engineKey View engine identifier.
     *
     * @return ViewRendererEngineInterface Matched view rendering engine.
     *
     * @throws LogicException           When no engines are registered in the registry.
     * @throws InvalidArgumentException When no engine matches the specified key.
     */
    public function getEngine(string $engineKey): ViewRendererEngineInterface
    {
        if ($this->engines === []) {
            throw new LogicException('No view renderer engines registered in registry.');
        }

        $engine = array_find($this->engines, static fn (ViewRendererEngineInterface $e) => $e->supports($engineKey));
        if ($engine !== null) {
            return $engine;
        }

        throw new InvalidArgumentException("Unsupported view renderer engine '$engineKey'.");
    }

    /**
     * Resolves the target view rendering engine, falling back to configured default.
     *
     * @param string|null $engine Explicit engine name requested, or null for default.
     *
     * @return ViewRendererEngineInterface Matched view engine.
     *
     * @throws LogicException           When no engines are registered or the default engine is missing.
     * @throws InvalidArgumentException When the requested engine is unsupported.
     */
    private function resolveEngine(?string $engine): ViewRendererEngineInterface
    {
        if ($this->engines === []) {
            throw new LogicException('No view renderer engines registered in registry.');
        }

        if ($engine !== null) {
            return $this->getEngine($engine);
        }

        $defaultEngine = $this->viewProperties->getDefaultEngine();
        $matched = array_find($this->engines, static fn (ViewRendererEngineInterface $e) => $e->supports($defaultEngine));
        if ($matched !== null) {
            return $matched;
        }

        throw new LogicException("No view renderer engine registered for default engine '$defaultEngine'.");
    }
}
