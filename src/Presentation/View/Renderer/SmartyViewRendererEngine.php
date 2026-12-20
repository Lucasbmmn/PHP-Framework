<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Renderer;

use JsonSerializable;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Presentation\View\Exception\TemplateNotFoundException;
use Lucasbmmn\Framework\Presentation\View\Exception\ViewRenderException;
use Lucasbmmn\Framework\Presentation\View\Property\SmartyProperties;
use Override;
use Smarty\Exception as SmartyException;
use Smarty\Smarty;

/**
 * View rendering engine adapter powered by the Smarty template engine.
 */
final readonly class SmartyViewRendererEngine implements ViewRendererEngineInterface
{
    /**
     * @param Smarty           $smarty     Underlying Smarty template instance.
     * @param SmartyProperties $properties Smarty configuration settings.
     */
    public function __construct(
        private Smarty $smarty,
        private SmartyProperties $properties,
    ) {}

    #[Override]
    public function supports(string $engine): bool
    {
        return $engine === 'smarty';
    }

    #[Override]
    public function render(string $template, mixed $data = null): string
    {
        $extension = $this->properties->getDefaultExtension();
        $templateFile = str_ends_with($template, $extension)
            ? $template
            : "$template$extension";

        try {
            if (!$this->smarty->templateExists($templateFile)) {
                throw new TemplateNotFoundException("Template '$templateFile' not found.");
            }

            $this->assignData($data);
            $renderer = $this->smarty->fetch($templateFile);
        } catch (SmartyException $e) {
            throw new ViewRenderException(
                "Failed to render template '$templateFile': {$e->getMessage()}",
                $e->getCode(),
                $e,
            );
        } finally {
            $this->smarty->clearAllAssign();
        }

        return $renderer;
    }

    /**
     * Assigns a data payload to Smarty template variables.
     *
     * Unpacks associative arrays, stdClass properties, and JsonSerializable instances into root template variables.
     *
     * @param mixed $data Data payload to expose to the template.
     *
     * @throws InvalidArgumentException When data is not unpackable into key-value pairs.
     */
    private function assignData(mixed $data): void
    {
        $variables = null;

        if ($data === null) {
            $variables = [];
        } elseif (is_array($data)) {
            $variables = $data;
        } elseif (is_object($data)) {
            $variables = $data instanceof JsonSerializable ? $data->jsonSerialize() : get_object_vars($data);
        }

        if (!is_array($variables)) {
            throw new InvalidArgumentException('View data must be an array or an object with extractable properties, ' . get_debug_type($data) . ' given.');
        }

        foreach ($variables as $key => $val) {
            $this->smarty->assign((string) $key, $val);
        }
    }
}
