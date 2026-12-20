<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Renderer;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Exception\LogicException;

/**
 * Contract for rendering template files with data payloads into HTML strings.
 */
interface ViewRendererInterface
{
    /**
     * Renders a template with parameters.
     *
     * @param string      $template Path or identifier of the template file.
     * @param mixed       $data     View parameters payload (DTO object, array, or null).
     * @param string|null $engine   Optional template engine key (e.g. 'smarty', 'php', 'twig').
     *
     * @return string Rendered HTML content.
     *
     * @throws LogicException           When no engines are registered or default engine is missing.
     * @throws InvalidArgumentException When the specified engine is not supported.
     */
    public function render(string $template, mixed $data = null, ?string $engine = null): string;
}
