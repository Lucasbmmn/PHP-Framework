<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Config;

use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Util\Path;
use Override;

/**
 * Factory responsible for initializing the environment and loading configuration files.
 *
 * Supports cached environment variables in production and fallback dotenv loading in development.
 */
final readonly class ConfigFactory implements ConfigFactoryInterface
{
    /**
     * @param string            $baseDir    Project root directory.
     * @param EnvInterface|null $env        Optional pre-configured Env instance.
     * @param string|null       $configFile Optional custom path to config.php (defaults to config/config.php).
     * @param string|null       $cacheDir   Optional custom cache directory path for cached env vars.
     */
    public function __construct(
        private string $baseDir,
        private ?EnvInterface $env = null,
        private ?string $configFile = null,
        private ?string $cacheDir = null,
    ) {}

    #[Override]
    public function create(): array
    {
        $env = $this->env ?? new Env($this->baseDir, $this->loadEnvironment());

        $configFile = $this->configFile ?? Path::resolve($this->baseDir, 'config/config.php');
        $config = [];

        if (file_exists($configFile)) {
            $config = require $configFile;

            if (is_callable($config)) {
                $config = $config($env);
            }

            if (!is_array($config)) {
                throw new LogicException(sprintf(
                    'Configuration file "%s" must return an array or a callable returning an array, %s returned.',
                    $configFile,
                    get_debug_type($config),
                ));
            }
        }

        /** @var array<string, mixed> $config */
        return $config;
    }

    /**
     * Loads the environment (from cache or .env) if not already loaded into $_ENV and returns $_ENV.
     *
     * @return array<string, mixed> Environment variables map.
     */
    private function loadEnvironment(): array
    {
        $envCacheDir = getenv('APP_CACHE_DIR');
        $rawCacheDir = $this->cacheDir
            ?? (isset($_ENV['APP_CACHE_DIR']) && is_string($_ENV['APP_CACHE_DIR']) ? $_ENV['APP_CACHE_DIR'] : null)
            ?? (isset($_SERVER['APP_CACHE_DIR']) && is_string($_SERVER['APP_CACHE_DIR']) ? $_SERVER['APP_CACHE_DIR'] : null)
            ?? ($envCacheDir !== false ? $envCacheDir : null)
            ?? 'var/cache';

        $cacheDir = Path::resolve($this->baseDir, $rawCacheDir);
        $envCacheFile = Path::resolve($cacheDir, 'env.php');
        $dotEnvFile = Path::resolve($this->baseDir, '.env');

        if (file_exists($envCacheFile)) {
            $cachedVars = require $envCacheFile;
            if (is_array($cachedVars)) {
                foreach ($cachedVars as $key => $value) {
                    $_ENV[$key] ??= $value;
                    $_SERVER[$key] ??= $value;
                }
            }
        } elseif (file_exists($dotEnvFile)) {
            Dotenv::load($dotEnvFile);
        }

        /** @var array<string, mixed> $env */
        $env = $_ENV;

        return $env;
    }
}
