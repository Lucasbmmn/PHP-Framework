<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Parser;

use Lucasbmmn\Framework\Presentation\Property\QueryParserProperties;
use Override;

/**
 * Parses raw HTTP query strings according to REST and web conventions.
 *
 * Supports:
 * - Repeated keys transformed into array elements (e.g. `?id=1&id=2` becomes `['id' => ['1', '2']]`).
 * - Bracket array notation (e.g. `?filter[]=a&filter[]=b`).
 * - JSON-encoded arrays and objects (e.g. `?filter=[1,2]` or `?meta={"a":1}`).
 * - Valueless flag parameters (e.g. `?flag` becomes `['flag' => '']`).
 *
 * @see https://datatracker.ietf.org/doc/html/rfc3986#section-3.4 RFC 3986: URI Query Component.
 */
final readonly class QueryParameterParser implements QueryParameterParserInterface
{
    /**
     * @param QueryParserProperties $properties Parser configuration properties.
     */
    public function __construct(
        private QueryParserProperties $properties,
    ) {}

    #[Override]
    public function parse(string $queryString): array
    {
        // Strip leading '?' if present and handle empty queries early
        $queryString = ltrim($queryString, '?');
        if ($queryString === '') {
            return [];
        }

        $parseRepeated = $this->properties->isParseRepeatedKeys();
        $parseJson = $this->properties->isParseJson();

        // Split query into discrete key=value fragments, discarding empty entries
        $parts = array_filter(explode('&', $queryString), static fn (string $part): bool => $part !== '');
        $pairs = [];
        $keyCounts = [];

        // Extract raw keys and values, counting occurrences to identify repeated keys
        foreach ($parts as $part) {
            if (str_contains($part, '=')) {
                [$rawKey, $rawValue] = explode('=', $part, 2);
            } else {
                $rawKey = $part;
                $rawValue = null;
            }
            $pairs[] = [$rawKey, $rawValue];
            $keyCounts[$rawKey] = ($keyCounts[$rawKey] ?? 0) + 1;
        }

        // Normalize repeated keys by appending '[]' so parse_str() collects them into arrays
        $normalizedParts = [];
        foreach ($pairs as [$rawKey, $rawValue]) {
            $key = $rawKey;
            $decodedKey = urldecode($rawKey);
            if ($parseRepeated && ($keyCounts[$rawKey] ?? 0) > 1 && !str_ends_with($decodedKey, '[]')) {
                $key .= '[]';
            }
            $normalizedParts[] = $rawValue !== null ? "$key=$rawValue" : $key;
        }

        // Delegate to PHP's parse_str() to construct nested associative arrays and handle URL decoding
        $normalizedQuery = implode('&', $normalizedParts);
        parse_str($normalizedQuery, $data);

        // Recursively decode JSON payloads embedded within values if enabled
        /** @var array<string, mixed> $result */
        $result = $this->processValues($data, $parseJson);

        return $result;
    }

    /**
     * Recursively traverses and transforms parsed query parameter values.
     *
     * When JSON parsing is enabled, strings containing valid JSON arrays (`[...]`) or
     * objects (`{...}`) are decoded into native PHP associative arrays. Nested array structures
     * are traversed recursively so that JSON strings inside query arrays are also decoded.
     *
     * @param mixed $value     The raw query parameter value, scalar, or nested array to process.
     * @param bool  $parseJson Whether JSON payload detection and decoding is enabled.
     *
     * @return mixed The recursively decoded array structure, decoded JSON payload, or unchanged scalar value.
     */
    private function processValues(mixed $value, bool $parseJson): mixed
    {
        // Recursively traverse array structures to inspect and decode nested elements
        if (is_array($value)) {
            return array_map(fn ($v) => $this->processValues($v, $parseJson), $value);
        }

        // Attempt JSON decoding only for string values enclosed in brackets or braces
        if (is_string($value) && $parseJson) {
            $trimmed = trim($value);
            if ((str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']'))
                || (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}'))
            ) {
                // Safely validate JSON syntax before decoding to prevent errors
                if (json_validate($trimmed)) {
                    $decoded = json_decode($trimmed, true);

                    // Recursively process decoded contents to support nested JSON structures
                    return $this->processValues($decoded, true);
                }
            }
        }

        return $value;
    }
}
