<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Routing\Attribute;

use Attribute;

/**
 * Attribute defining an HTTP PATCH route on a controller action.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class Patch extends Route
{
    /**
     * @param string      $path Route path pattern.
     * @param string|null $name Optional route name identifier.
     */
    public function __construct(
        string $path = '',
        ?string $name = null,
    ) {
        parent::__construct($path, 'PATCH', $name);
    }
}
