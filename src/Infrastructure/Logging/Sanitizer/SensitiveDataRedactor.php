<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer;

use Lucasbmmn\Framework\Infrastructure\Logging\Property\RedactionProperties;
use Override;
use Throwable;

/**
 * Sanitizer that masks sensitive keys and regex patterns in log contexts, payloads, and strings.
 */
final readonly class SensitiveDataRedactor implements SensitiveDataRedactorInterface
{
    /** @var list<string> */
    private array $sensitiveKeys;
    private ?string $queryParamRegex;

    /**
     * @param RedactionProperties $properties Redaction rules and pattern configuration.
     */
    public function __construct(
        private RedactionProperties $properties,
    ) {
        $this->sensitiveKeys = array_merge(
            $this->properties->getBodyKeys(),
            $this->properties->getHeaders(),
            $this->properties->getQueryParams(),
        )
        |> (static fn (array $keys): array => array_map('strtolower', $keys))
        |> array_unique(...)
        |> array_values(...);

        $queryParams = $this->properties->getQueryParams();
        $this->queryParamRegex = $queryParams !== []
            ? '/(?<=[?&])(' . implode('|', array_map('preg_quote', $queryParams)) . ')=([^&#\s]+)/i'
            : null;
    }

    #[Override]
    public function sanitizeString(string $value): string
    {
        if ($this->queryParamRegex !== null && str_contains($value, '=')) {
            $value = (string) preg_replace($this->queryParamRegex, '$1=[REDACTED]', $value);
        }

        foreach ($this->properties->getRegexPatterns() as $patternName => $pattern) {
            $replacement = '[REDACTED_' . strtoupper($patternName) . ']';
            $value = (string) preg_replace($pattern, $replacement, $value);
        }

        return $value;
    }

    #[Override]
    public function sanitizeArray(array $data): array
    {
        foreach ($data as $key => $value) {
            if (!$value instanceof Throwable) {
                // @phpstan-ignore function.alreadyNarrowedType (Arrays may contain integer keys at runtime)
                $isSensitiveKey = is_string($key) && in_array(ltrim(strtolower($key), ':'), $this->sensitiveKeys, true);

                if ($isSensitiveKey) {
                    $data[$key] = '[REDACTED]';
                } elseif (is_array($value)) {
                    /** @var array<string, mixed> $value */
                    $data[$key] = $this->sanitizeArray($value);
                } elseif (is_string($value)) {
                    $data[$key] = $this->sanitizeString($value);
                }
            }
        }

        return $data;
    }

    #[Override]
    public function sanitizeContext(array $context): array
    {
        return $this->sanitizeArray($context);
    }

    #[Override]
    public function sanitizeBody(string $body): string
    {
        if (json_validate($body)) {
            $decoded = json_decode($body, true);
            if (is_array($decoded)) {
                /** @var array<string, mixed> $decoded */
                $sanitizedArray = $this->sanitizeArray($decoded);

                return (string) json_encode($sanitizedArray);
            }
        }

        return $this->sanitizeString($body);
    }
}
