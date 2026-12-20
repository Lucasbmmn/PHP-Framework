<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for the Smarty template rendering engine.
 */
#[Property('view.smarty')]
final readonly class SmartyProperties
{
    /**
     * @param string $templateDir      Directory path containing template files.
     * @param string $compileDir       Directory path for storing compiled template files.
     * @param string $defaultExtension Default template file extension (e.g. '.tpl').
     */
    public function __construct(
        private string $templateDir = 'templates',
        private string $compileDir = 'var/cache/smarty',
        private string $defaultExtension = '.tpl',
    ) {}

    public function getTemplateDir(): string
    {
        return $this->templateDir;
    }

    public function getCompileDir(): string
    {
        return $this->compileDir;
    }

    public function getDefaultExtension(): string
    {
        return $this->defaultExtension;
    }
}
