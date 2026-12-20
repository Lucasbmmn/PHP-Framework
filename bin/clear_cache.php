<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Infrastructure\Cache\PrunableCacheInterface;
use Lucasbmmn\Framework\Infrastructure\Config\ConfigFactory;
use Lucasbmmn\Framework\Infrastructure\Container\ContainerFactory;
use Lucasbmmn\Framework\Infrastructure\Container\ModuleDefinitionScanner;
use Lucasbmmn\Framework\Property\ConfigPathResolver;
use Lucasbmmn\Framework\Property\PropertyHydrator;
use Lucasbmmn\Framework\Property\PropertyScanner;
use Lucasbmmn\Framework\Property\PropertyValueCaster;
use Lucasbmmn\Framework\Util\Path;
use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;

/** @var string $projectDir */
$projectDir = require __DIR__ . '/bootstrap.php';
$startTime = microtime(true);

// 1. Resolve Cache Directory
$rawCacheDir = $_ENV['APP_CACHE_DIR'] ?? 'var/cache';
if (!is_string($rawCacheDir) || $rawCacheDir === '') {
    $rawCacheDir = 'var/cache';
}
$cacheDir = Path::resolve($projectDir, $rawCacheDir);

// 2. Parse CLI Arguments
$rawArgv = $_SERVER['argv'] ?? $argv ?? [];
$argvList = is_array($rawArgv) ? $rawArgv : [];
$args = array_slice($argvList, 1);

$isDryRun = false;
$doPrune = false;
$clearEnv = false;
$clearRoutes = false;
$clearContainer = false;
$clearFiles = false;
$clearAppCache = false;

$targetsSpecified = false;

foreach ($args as $arg) {
    if (is_string($arg)) {
        $cleanArg = strtolower(ltrim($arg, '-'));
        match ($cleanArg) {
            'dry-run', 'dry' => $isDryRun = true,
            'prune' => $doPrune = true,
            'env' => $clearEnv = $targetsSpecified = true,
            'routes', 'route' => $clearRoutes = $targetsSpecified = true,
            'container', 'di' => $clearContainer = $targetsSpecified = true,
            'file', 'files', 'fs' => $clearFiles = $targetsSpecified = true,
            'app', 'data', 'db', 'cache' => $clearAppCache = $targetsSpecified = true,
            'all' => $clearEnv = $clearRoutes = $clearContainer = $clearFiles = $clearAppCache = $targetsSpecified = true,
            'help', 'h', '?' => displayHelpAndExit(),
            default => echoWarning("Unknown option/target: $arg (run with --help to see available targets)"),
        };
    }
}

// If no specific targets specified (and not just pruning), default to clearing all file caches
if (!$targetsSpecified && !$doPrune) {
    $clearEnv = true;
    $clearRoutes = true;
    $clearContainer = true;
    $clearFiles = true;
}

$modeNotice = $isDryRun ? " \e[33m(DRY-RUN MODE)\e[0m" : '';
echo "\e[1mClearing application cache...\e[0m$modeNotice\n\n";

$deletedFiles = 0;
$freedBytes = 0;

// Helper: Safely delete a file or directory tree using SPL Iterators
$deletePath = static function (string $path) use ($isDryRun, &$deletedFiles, &$freedBytes): bool {
    if (!file_exists($path)) {
        return false;
    }

    if (is_file($path) || is_link($path)) {
        $size = (int) filesize($path);
        if ($isDryRun || unlink($path)) {
            $deletedFiles++;
            $freedBytes += $size;

            return true;
        }

        return false;
    }

    if (is_dir($path)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        $success = true;
        foreach ($iterator as $item) {
            /** @var SplFileInfo $item */
            $itemPath = $item->getPathname();
            if ($item->isDir() && !$item->isLink()) {
                if (!$isDryRun && !rmdir($itemPath)) {
                    $success = false;
                }
            } else {
                $size = (int) $item->getSize();
                if ($isDryRun || unlink($itemPath)) {
                    $deletedFiles++;
                    $freedBytes += $size;
                } else {
                    $success = false;
                }
            }
        }

        if ($isDryRun || rmdir($path)) {
            return $success;
        }
    }

    return false;
};

// Target 1: Environment Variables Cache
if ($clearEnv || $clearFiles) {
    $envFile = $cacheDir . '/env.php';
    if (file_exists($envFile)) {
        $deletePath($envFile);
        echo "  \e[32m[OK]\e[0m Cleared environment cache \e[90m($envFile)\e[0m\n";
    } else {
        echo "  \e[33m[SKIP]\e[0m Environment cache file not present\n";
    }
}

// Target 2: FastRoute Compiled Routes
if ($clearRoutes || $clearFiles) {
    $routesFile = $cacheDir . '/routes.cache.php';
    if (file_exists($routesFile)) {
        $deletePath($routesFile);
        echo "  \e[32m[OK]\e[0m Cleared routes cache \e[90m($routesFile)\e[0m\n";
    } else {
        echo "  \e[33m[SKIP]\e[0m Routes cache file not present\n";
    }
}

// Target 3: PHP-DI Compiled Container Cache
if ($clearContainer || $clearFiles) {
    $compiledContainerFile = $cacheDir . '/CompiledContainer.php';
    if (file_exists($compiledContainerFile)) {
        $deletePath($compiledContainerFile);
        echo "  \e[32m[OK]\e[0m Cleared compiled container cache \e[90m($compiledContainerFile)\e[0m\n";
    } else {
        echo "  \e[33m[SKIP]\e[0m Compiled container cache file not present\n";
    }

    $propertyClassesFile = $cacheDir . '/property_classes.php';
    if (file_exists($propertyClassesFile)) {
        $deletePath($propertyClassesFile);
        echo "  \e[32m[OK]\e[0m Cleared property classes cache \e[90m($propertyClassesFile)\e[0m\n";
    } else {
        echo "  \e[33m[SKIP]\e[0m Property classes cache file not present\n";
    }
}

// Target 4: Any other residual files/folders in var/cache/
if ($clearFiles && is_dir($cacheDir)) {
    $scanned = scandir($cacheDir);
    $items = array_diff($scanned !== false ? $scanned : [], ['.', '..', 'env.php', 'routes.cache.php', 'CompiledContainer.php', 'property_classes.php']);
    $clearedCount = 0;
    foreach ($items as $item) {
        if ($deletePath($cacheDir . '/' . $item)) {
            $clearedCount++;
        }
    }
    if ($clearedCount > 0) {
        echo "  \e[32m[OK]\e[0m Cleared $clearedCount additional filesystem item(s)\n";
    }
}

// Helper: Safely resolve DI container (via standard ContainerFactory)
$getContainer = static function () use ($projectDir): ContainerInterface {
    $factory = new ContainerFactory(
        $projectDir,
        new ConfigFactory($projectDir),
        new PropertyScanner(),
        new PropertyHydrator(
            new ConfigPathResolver(),
            new PropertyValueCaster(),
        ),
        new ModuleDefinitionScanner(),
    );

    return $factory->create();
};

// Target 5: Application Data Cache (PSR-16 CacheInterface)
if ($clearAppCache) {
    if ($isDryRun) {
        echo "  \e[33m[DRY-RUN]\e[0m Would clear application data cache (PSR-16)\n";
    } else {
        try {
            $container = $getContainer();
            if ($container->has(CacheInterface::class)) {
                $appCache = $container->get(CacheInterface::class);
                if (!$appCache instanceof CacheInterface) {
                    throw new RuntimeException('Container entry for ' . CacheInterface::class . ' is not an instance of CacheInterface.');
                }
                $appCache->clear();
                echo "  \e[32m[OK]\e[0m Cleared application data cache (PSR-16)\n";
            }
        } catch (Throwable $e) {
            echoWarning("Failed to clear application data cache: {$e->getMessage()}");
        }
    }
}

// Option: Prune Expired Cache Entries
if ($doPrune) {
    if ($isDryRun) {
        echo "  \e[33m[DRY-RUN]\e[0m Would prune expired items from application storage\n";
    } else {
        try {
            $container = $getContainer();
            if ($container->has(PrunableCacheInterface::class)) {
                $prunable = $container->get(PrunableCacheInterface::class);
                if (!$prunable instanceof PrunableCacheInterface) {
                    throw new RuntimeException('Container entry for ' . PrunableCacheInterface::class . ' is not an instance of PrunableCacheInterface.');
                }
                $pruned = $prunable->prune();
                if ($pruned) {
                    echo "  \e[32m[OK]\e[0m Pruned expired cache items from application storage\n";
                } else {
                    echo "  \e[33m[WARN]\e[0m Pruning application cache returned false\n";
                }
            }
        } catch (Throwable $e) {
            echoWarning("Failed to prune application cache: {$e->getMessage()}");
        }
    }
}

// Reset OPcache if available
if (!$isDryRun && function_exists('opcache_reset')) {
    if (opcache_reset()) {
        echo "  \e[32m[OK]\e[0m Flushed OPcache memory\n";
    }
}

$durationMs = round((microtime(true) - $startTime) * 1000, 2);
$formattedSize = formatBytes($freedBytes);

$verb = $isDryRun ? 'Would remove' : 'Removed';
echo "\n\e[32;1mCache operation complete!\e[0m ($verb $deletedFiles file(s), $formattedSize in {$durationMs}ms)\n";

function displayHelpAndExit(): never
{
    echo <<<HELP
        \e[1;36mCache Maintenance Tool\e[0m

        \e[1;33mUsage:\e[0m
          php vendor/bin/clear_cache.php \e[32m[options]\e[0m \e[36m[targets]\e[0m

        \e[1;33mTargets:\e[0m
          \e[36mall\e[0m         Clear all file caches & application data cache
          \e[36menv\e[0m         Clear environment variables cache \e[90m(var/cache/env.php)\e[0m
          \e[36mroutes\e[0m      Clear FastRoute compiled routes \e[90m(var/cache/routes.cache.php)\e[0m
          \e[36mcontainer\e[0m   Clear compiled DI Container cache \e[90m(var/cache/CompiledContainer.php)\e[0m
          \e[36mfiles\e[0m       Clear all filesystem cache files \e[90m(var/cache/*)\e[0m
          \e[36mapp\e[0m         Clear PSR-16 application data cache \e[90m(database/filesystem/apcu)\e[0m

        \e[1;33mOptions:\e[0m
          \e[32m--dry-run\e[0m   Simulate operation without modifying files or storage
          \e[32m--prune\e[0m     Prune expired items from storage backend (DB, filesystem)
          \e[32m-h, --help\e[0m  Display this help message

        \e[1;33mExamples:\e[0m
          php vendor/bin/clear_cache.php
          php vendor/bin/clear_cache.php \e[32m--dry-run\e[0m
          php vendor/bin/clear_cache.php \e[32m--prune\e[0m
          php vendor/bin/clear_cache.php \e[36mapp\e[0m
          php vendor/bin/clear_cache.php \e[36mall\e[0m \e[32m--prune\e[0m

        HELP;

    exit(0);
}

function echoWarning(string $message): void
{
    echo "  \e[33m[WARN]\e[0m $message\n";
}
