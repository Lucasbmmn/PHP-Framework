<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Infrastructure\Config\Dotenv;
use Lucasbmmn\Framework\Util\Path;

/** @var string $projectDir */
$projectDir = require __DIR__ . '/bootstrap.php';
$startTime = microtime(true);

// Parse CLI Arguments
$rawArgv = $_SERVER['argv'] ?? $argv ?? [];
$argvList = is_array($rawArgv) ? $rawArgv : [];
$args = array_slice($argvList, 1);
$isDryRun = in_array('--dry-run', $args, true) || in_array('dry', $args, true);

if (in_array('-h', $args, true) || in_array('--help', $args, true) || in_array('help', $args, true) || in_array('?', $args, true)) {
    echo <<<HELP
        \e[1;36mEnvironment Variable Dumper Tool\e[0m

        \e[1;33mUsage:\e[0m
          php vendor/bin/dump_env.php \e[32m[options]\e[0m

        \e[1;33mOptions:\e[0m
          \e[32m--dry-run\e[0m   Simulate dumping without writing files
          \e[32m-h, --help\e[0m  Display this help message

        HELP;

    exit(0);
}

$envFile = $projectDir . '/.env';
if (!file_exists($envFile)) {
    echo "  \e[33m[WARN]\e[0m No .env file found at \e[90m$envFile\e[0m\n";
    $envVars = [];
} else {
    $envVars = Dotenv::load($envFile);
}

$rawCacheDir = (isset($_ENV['APP_CACHE_DIR']) && is_string($_ENV['APP_CACHE_DIR']))
    ? $_ENV['APP_CACHE_DIR']
    : ($envVars['APP_CACHE_DIR'] ?? 'var/cache');
$cacheDir = Path::resolve($projectDir, $rawCacheDir);

$cacheFile = $cacheDir . '/env.php';

$modeNotice = $isDryRun ? " \e[33m(DRY-RUN MODE)\e[0m" : '';
echo "\e[1mDumping environment variables...\e[0m$modeNotice\n\n";

$content = "<?php\n\n";
$content .= '// Generated environment cache on ' . date('Y-m-d H:i:s') . "\n";
$content .= "// DO NOT MODIFY THIS FILE DIRECTLY.\n\n";
$content .= 'return ' . var_export($envVars, true) . ";\n";

$byteSize = strlen($content);

if (!$isDryRun) {
    if (!is_dir($cacheDir) && !mkdir($cacheDir, 0o775, true) && !is_dir($cacheDir)) {
        echo "  \e[31m[ERROR]\e[0m Failed to create cache directory: \e[90m$cacheDir\e[0m\n";

        exit(1);
    }

    // 1. Write to a temporary file on the same filesystem using exclusive lock
    $tmpFile = $cacheFile . '.' . bin2hex(random_bytes(8)) . '.tmp';
    if (file_put_contents($tmpFile, $content, LOCK_EX) === false) {
        echo "  \e[31m[ERROR]\e[0m Failed to write temporary cache file: \e[90m$tmpFile\e[0m\n";

        exit(1);
    }

    // 2. Perform OS-level atomic filesystem rename
    if (!rename($tmpFile, $cacheFile)) {
        if (file_exists($tmpFile)) {
            unlink($tmpFile);
        }
        echo "  \e[31m[ERROR]\e[0m Failed to move cache file into place at: \e[90m$cacheFile\e[0m\n";

        exit(1);
    }

    // 3. Invalidate compiled OPcache bytecode for this specific script
    if (function_exists('opcache_invalidate')) {
        opcache_invalidate($cacheFile, true);
    }
}

$durationMs = round((microtime(true) - $startTime) * 1000, 2);
$formattedSize = formatBytes($byteSize);
$count = count($envVars);

$verb = $isDryRun ? 'Would dump' : 'Successfully dumped';
echo "  \e[32m[OK]\e[0m $verb \e[1m$count\e[0m environment variable(s) to \e[90m$cacheFile\e[0m ($formattedSize in {$durationMs}ms)\n";
