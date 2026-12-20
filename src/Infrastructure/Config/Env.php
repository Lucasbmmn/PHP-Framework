<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Config;

use Lucasbmmn\Framework\Util\Path;
use Override;
use Stringable;

/**
 * Provides access to environment variables with type casting and path resolution.
 */
final readonly class Env implements EnvInterface
{
    /**
     * @param string               $baseDir   Project root directory used to resolve relative paths.
     * @param array<string, mixed> $variables Environment variables map.
     */
    public function __construct(
        private string $baseDir,
        private array $variables,
    ) {}

    #[Override]
    public function get(string $key): mixed
    {
        return $this->variables[$key] ?? null;
    }

    #[Override]
    public function getString(string $key, ?string $default = ''): ?string
    {
        $val = $this->get($key);

        return (is_string($val) || is_numeric($val) || $val instanceof Stringable) ? (string) $val : $default;
    }

    #[Override]
    public function getBool(string $key, ?bool $default = false): ?bool
    {
        $val = $this->get($key);

        return $val !== null ? filter_var($val, FILTER_VALIDATE_BOOLEAN) : $default;
    }

    #[Override]
    public function getInt(string $key, ?int $default = 0): ?int
    {
        $val = $this->get($key);

        return (is_scalar($val) && $val !== '') ? (int) $val : $default;
    }

    #[Override]
    public function getFloat(string $key, ?float $default = 0.0): ?float
    {
        $val = $this->get($key);

        return (is_scalar($val) && $val !== '') ? (float) $val : $default;
    }

    #[Override]
    public function getPath(string $key, ?string $default = ''): ?string
    {
        $val = $this->get($key);
        $rawPath = (is_string($val) || is_numeric($val) || $val instanceof Stringable) ? (string) $val : $default;

        if ($rawPath === null) {
            return null;
        }

        if ($rawPath === '') {
            $rawPath = $default ?? '';
        }

        return Path::resolve($this->baseDir, $rawPath);
    }

    #[Override]
    public function getArray(string $key, ?array $default = [], string $separator = ','): ?array
    {
        $val = $this->get($key);

        if (is_array($val)) {
            $items = [];
            foreach ($val as $item) {
                if (is_string($item) || is_numeric($item) || $item instanceof Stringable) {
                    $trimmed = trim((string) $item);
                    if ($trimmed !== '') {
                        $items[] = $trimmed;
                    }
                }
            }

            return $items;
        }

        if (!is_string($val) && !is_numeric($val) && !$val instanceof Stringable) {
            return $default;
        }

        $raw = trim((string) $val);
        if ($raw === '') {
            return $default;
        }

        $parts = explode($separator, $raw);

        return array_values(array_filter(
            array_map(trim(...), $parts),
            static fn (string $item): bool => $item !== '',
        ));
    }
}
