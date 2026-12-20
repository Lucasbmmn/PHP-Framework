<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Renderer;

/**
 * Contract for view rendering engine adapters (e.g. Smarty, Twig, native PHP).
 */
interface ViewRendererEngineInterface
{
    /**
     * Checks if this engine supports the specified view renderer key (e.g. 'smarty', 'php', 'twig').
     *
     * @param string $engine Engine identifier name.
     *
     * @return bool True if the engine handles the given identifier, false otherwise.
     */
    public function supports(string $engine): bool;

    /**
     * Renders a template into a string.
     *
     * @param string $template Template name or path.
     * @param mixed  $data     Template data payload (DTO object, array, or null).
     *
     * @return string Rendered output string.
     */
    public function render(string $template, mixed $data = null): string;
}
