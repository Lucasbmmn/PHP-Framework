<?php

declare(strict_types=1);

$autoloadPath = array_find([
    dirname(__DIR__) . '/vendor/autoload.php',
    dirname(__DIR__, 2) . '/autoload.php',
    dirname(__DIR__, 3) . '/autoload.php',
    dirname(__DIR__, 4) . '/autoload.php',
], static fn (string $path): bool => file_exists($path));

if ($autoloadPath === null) {
    fwrite(STDERR, "Unable to find composer autoload.php\n");

    exit(1);
}

require_once $autoloadPath;

use Lucasbmmn\Framework\Util\Path;

if (!function_exists('formatBytes')) {
    /**
     * Formats byte count into a human-readable string.
     */
    function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }

        return $bytes . ' B';
    }
}

// Traverse upward to resolve the application root containing composer.json
$current = __DIR__;
while (($parent = dirname($current)) !== $current) {
    if (strcasecmp(basename($current), 'vendor') === 0 && file_exists(Path::resolve($parent, 'composer.json'))) {
        return $parent;
    }
    $current = $parent;
}

return dirname(__DIR__);
