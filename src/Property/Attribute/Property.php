<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Property\Attribute;

use Attribute;

/**
 * Attribute used to mark classes, properties, or parameters for configuration binding.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Property
{
    /**
     * @param string|null $path Configuration key prefix (on class) or path/key (on parameter/property).
     */
    public function __construct(
        private ?string $path = null,
    ) {}

    public function getPath(): ?string
    {
        return $this->path;
    }
}
