<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties for HTTP query parameter parsing conventions.
 */
#[Property('query')]
final readonly class QueryParserProperties
{
    /**
     * @param bool $parseRepeatedKeys Whether to parse repeated keys (?k=1&k=2) into arrays.
     * @param bool $parseJson         Whether to parse JSON-encoded arrays/objects (?k=[1,2]) into arrays.
     */
    public function __construct(
        private bool $parseRepeatedKeys = true,
        private bool $parseJson = true,
    ) {}

    /**
     * @return bool Whether repeated key query parameters (?k=1&k=2) should be parsed into arrays.
     */
    public function isParseRepeatedKeys(): bool
    {
        return $this->parseRepeatedKeys;
    }

    /**
     * @return bool Whether JSON-encoded array/object query values should be parsed into arrays.
     */
    public function isParseJson(): bool
    {
        return $this->parseJson;
    }
}
