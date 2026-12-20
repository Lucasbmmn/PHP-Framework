<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Config;

/**
 * Contract for reading strongly typed environment variables.
 */
interface EnvInterface
{
    /**
     * Retrieves a raw environment variable value.
     *
     * @param string $key Environment variable name.
     *
     * @return mixed Raw value or null if not set.
     */
    public function get(string $key): mixed;

    /**
     * Retrieves an environment variable cast to a string.
     *
     * @param string      $key     Environment variable name.
     * @param string|null $default Fallback value if variable is missing or null.
     */
    public function getString(string $key, ?string $default = ''): ?string;

    /**
     * Retrieves an environment variable cast to a boolean.
     *
     * @param string    $key     Environment variable name.
     * @param bool|null $default Fallback value if variable is missing or null.
     */
    public function getBool(string $key, ?bool $default = false): ?bool;

    /**
     * Retrieves an environment variable cast to an integer.
     *
     * @param string   $key     Environment variable name.
     * @param int|null $default Fallback value if variable is missing or null.
     */
    public function getInt(string $key, ?int $default = 0): ?int;

    /**
     * Retrieves an environment variable cast to a float.
     *
     * @param string     $key     Environment variable name.
     * @param float|null $default Fallback value if variable is missing or null.
     */
    public function getFloat(string $key, ?float $default = 0.0): ?float;

    /**
     * Retrieves an environment variable path resolved against the project root directory.
     *
     * @param string      $key     Environment variable name.
     * @param string|null $default Fallback relative or absolute path if variable is missing.
     *
     * @return string|null Absolute filesystem path, or null if default is null and variable is missing.
     */
    public function getPath(string $key, ?string $default = ''): ?string;

    /**
     * Retrieves an environment variable parsed as a list of strings (from a delimiter-separated string or array).
     *
     * @param string            $key       Environment variable name.
     * @param list<string>|null $default   Fallback list if variable is missing or empty.
     * @param non-empty-string  $separator Delimiter used to split string values.
     *
     * @return list<string>|null Parsed list of trimmed strings, or default.
     */
    public function getArray(string $key, ?array $default = [], string $separator = ','): ?array;
}
