<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Property;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for view rendering and error template mappings.
 */
#[Property('view')]
final readonly class ViewProperties
{
    /**
     * @param array<int|string, string> $errorTemplates Map of HTTP status code (or 'default') to template name.
     * @param string                    $defaultEngine  Default view rendering engine identifier (e.g. 'smarty').
     */
    public function __construct(
        private array $errorTemplates = [],
        private string $defaultEngine = 'smarty',
    ) {}

    public function getDefaultEngine(): string
    {
        return $this->defaultEngine;
    }

    /**
     * Resolves the template name for a given HTTP status.
     *
     * @param HttpStatus $status HTTP status.
     *
     * @return string Resolved template name or string representation of the status code.
     */
    public function getErrorTemplate(HttpStatus $status): string
    {
        return $this->errorTemplates[$status->value]
            ?? $this->errorTemplates[(string) $status->value]
            ?? $this->errorTemplates['default']
            ?? (string) $status->value;
    }
}
