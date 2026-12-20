<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for HTTP routing and URL path prefixing.
 */
#[Property('routing')]
final readonly class RoutingProperties
{
    /**
     * @param string $pathPrefix Global URL path prefix prepended to application routes.
     */
    public function __construct(
        private string $pathPrefix = '',
    ) {}

    public function getPathPrefix(): string
    {
        return $this->pathPrefix;
    }
}
