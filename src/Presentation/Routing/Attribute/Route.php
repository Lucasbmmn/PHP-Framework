<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Routing\Attribute;

use Attribute;

/**
 * Attribute used on classes or methods to declare routing URL paths and supported HTTP methods.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
readonly class Route
{
    /** @var list<string> */
    private array $methods;

    /**
     * @param string              $path    The route URL pattern (e.g. '/examples', '/{id:\d+}').
     * @param list<string>|string $methods HTTP method(s) (e.g. 'GET', ['GET', 'POST']).
     * @param string|null         $name    Optional route name.
     */
    public function __construct(
        private string $path = '',
        array|string $methods = 'GET',
        private ?string $name = null,
    ) {
        $methodsList = is_array($methods) ? $methods : [$methods];
        $this->methods = array_map('strtoupper', $methodsList);
    }

    /**
     * @return list<string>
     */
    public function getMethods(): array
    {
        return $this->methods;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getPath(): string
    {
        return $this->path;
    }
}
