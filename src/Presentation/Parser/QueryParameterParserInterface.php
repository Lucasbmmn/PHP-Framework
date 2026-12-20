<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Parser;

/**
 * Parses raw HTTP query strings into structured arrays according to REST/HTTP conventions.
 */
interface QueryParameterParserInterface
{
    /**
     * Parses a raw query string into an associative array, handling repeated keys (?k=1&k=2),
     * bracket notation (?k[]=1), and JSON-encoded arrays/objects (?k=[1,2]).
     *
     * @param string $queryString The raw query string (e.g. "query=1&query=2" or "query=[1,2]").
     *
     * @return array<string, mixed> Structured key-value mapping of parsed query parameters.
     */
    public function parse(string $queryString): array;
}
