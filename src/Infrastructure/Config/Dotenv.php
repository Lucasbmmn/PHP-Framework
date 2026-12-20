<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Config;

/**
 * Environment file parser and loader.
 */
final class Dotenv
{
    /**
     * Loads a .env file into $_ENV and $_SERVER and returns the parsed variables.
     *
     * @param string $path Path to the .env file.
     *
     * @return array<string, string> Parsed environment variables.
     */
    public static function load(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        $content = file_get_contents($path);
        if ($content === false) {
            return [];
        }

        $variables = self::parse($content);

        foreach ($variables as $key => $value) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        return $variables;
    }

    /**
     * Parses .env string content into key-value pairs.
     *
     * @param string $content Raw .env file content.
     *
     * @return array<string, string> Parsed key-value map.
     */
    public static function parse(string $content): array
    {
        $variables = [];
        $lines = preg_split('/\r\n|\r|\n/', $content);

        if ($lines === false) {
            return [];
        }

        foreach ($lines as $line) {
            $line = trim($line);

            // Skip empty lines and comment lines starting with '#'
            if ($line !== '' && $line[0] !== '#') {
                $pos = strpos($line, '=');
                if ($pos !== false) {
                    $key = trim(substr($line, 0, $pos));
                    if ($key !== '') {
                        $value = trim(substr($line, $pos + 1));

                        // Strip unquoted inline comments (e.g. 'KEY=value # comment')
                        if (!str_starts_with($value, '"') && !str_starts_with($value, "'")) {
                            $commentPos = strpos($value, ' #');
                            if ($commentPos === false) {
                                $commentPos = strpos($value, "\t#");
                            }
                            if ($commentPos !== false) {
                                $value = trim(substr($value, 0, $commentPos));
                            }
                        }

                        // Remove surrounding quotes and handle escape characters for double quotes
                        $len = strlen($value);
                        if ($len >= 2) {
                            $first = $value[0];
                            $last = $value[-1];
                            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                                $value = substr($value, 1, -1);
                                if ($first === '"') {
                                    $value = stripcslashes($value);
                                }
                            }
                        }

                        $variables[$key] = $value;
                    }
                }
            }
        }

        return $variables;
    }
}
