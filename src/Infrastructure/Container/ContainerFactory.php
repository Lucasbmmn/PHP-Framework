<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Container;

use Closure;
use DI\Container;
use DI\ContainerBuilder;
use DI\Factory\RequestedEntry;
use Exception;
use Lucasbmmn\Framework\Application\ApplicationPaths;
use Lucasbmmn\Framework\Application\ApplicationPathsInterface;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Exception\RuntimeException;
use Lucasbmmn\Framework\Infrastructure\Config\ConfigFactoryInterface;
use Lucasbmmn\Framework\Infrastructure\Config\ConfigProvider;
use Lucasbmmn\Framework\Infrastructure\Config\ConfigProviderInterface;
use Lucasbmmn\Framework\Infrastructure\Config\Enum\EnvironmentEnum;
use Lucasbmmn\Framework\Property\PropertyHydratorInterface;
use Lucasbmmn\Framework\Property\PropertyScannerInterface;
use Lucasbmmn\Framework\Util\Path;
use Override;
use Psr\Container\ContainerInterface;
use Random\RandomException;

use function DI\value;

/**
 * Factory that scans modules, properties, and configuration to assemble the PHP-DI container.
 *
 * Supports container compilation in production, automatic #[Property] scanning,
 * and discovery of modular container.php definition files.
 */
final class ContainerFactory implements ContainerFactoryInterface
{
    /** @var array<string, mixed>|null */
    private ?array $config = null;

    /**
     * @param string                           $baseDir                 Project root directory.
     * @param ConfigFactoryInterface           $configFactory           Configuration loader factory.
     * @param PropertyScannerInterface         $propertyScanner         Scanner for #[Property] classes.
     * @param PropertyHydratorInterface        $propertyHydrator        Hydrator for configuration binding.
     * @param ModuleDefinitionScannerInterface $moduleDefinitionScanner Scanner for discovering container.php module definitions.
     * @param array<string, mixed>             $additionalDefinitions   Optional service definitions to register.
     */
    public function __construct(
        private readonly string $baseDir,
        private readonly ConfigFactoryInterface $configFactory,
        private readonly PropertyScannerInterface $propertyScanner,
        private readonly PropertyHydratorInterface $propertyHydrator,
        private readonly ModuleDefinitionScannerInterface $moduleDefinitionScanner,
        private readonly array $additionalDefinitions = [],
    ) {}

    #[Override]
    public function create(): Container
    {
        $builder = new ContainerBuilder();
        $builder->useAutowiring(true);

        $appConfig = $this->getAppConfig();
        $env = is_string($appConfig['env'] ?? null) ? $appConfig['env'] : 'production';
        $isProd = EnvironmentEnum::fromString($env)->isProduction();
        $cacheDir = is_string($appConfig['cache_dir'] ?? null) ? $appConfig['cache_dir'] : null;

        if ($isProd && $cacheDir !== null) {
            $builder->enableCompilation(Path::resolve($this->baseDir, $cacheDir));
        }

        $builder->addDefinitions($this->collectDefinitions());

        try {
            return $builder->build();
        } catch (Exception $e) {
            throw new RuntimeException(
                "Failed to build dependency injection container: {$e->getMessage()}",
                previous: $e,
            );
        }
    }

    #[Override]
    public function collectDefinitions(): array
    {
        $config = $this->getConfig();

        $definitions = [
            ApplicationPathsInterface::class => value(new ApplicationPaths($this->baseDir)),
            ConfigProviderInterface::class => value(new ConfigProvider($config)),
            PropertyHydratorInterface::class => value($this->propertyHydrator),
            PropertyScannerInterface::class => value($this->propertyScanner),
            ModuleDefinitionScannerInterface::class => value($this->moduleDefinitionScanner),
        ];

        $frameworkSrc = dirname(__DIR__, 2);
        $appConfig = $this->getAppConfig();
        $srcDir = is_string($appConfig['src_dir'] ?? null) ? $appConfig['src_dir'] : 'src';
        $appSrc = Path::resolve($this->baseDir, $srcDir);
        $isExternalApp = is_dir($appSrc) && realpath($appSrc) !== realpath($frameworkSrc);

        $propertyDirectories = [$frameworkSrc];
        if ($isExternalApp) {
            $propertyDirectories[] = $appSrc;
        }

        return array_replace(
            $definitions,
            $this->collectPropertyDefinitions($propertyDirectories),
            $this->moduleDefinitionScanner->scan($frameworkSrc),
            $isExternalApp ? $this->moduleDefinitionScanner->scan($appSrc) : [],
            $this->additionalDefinitions,
        );
    }

    /**
     * Returns the loaded configuration, loading it lazily if not already initialized.
     *
     * @return array<string, mixed> The loaded configuration tree.
     */
    private function getConfig(): array
    {
        return $this->config ??= $this->configFactory->create();
    }

    /**
     * Returns the app configuration section.
     *
     * @return array<string, mixed>
     */
    private function getAppConfig(): array
    {
        $config = $this->getConfig();
        if (!isset($config['app'])) {
            return [];
        }

        if (!is_array($config['app'])) {
            throw new LogicException(
                sprintf('Configuration key "app" must be an array, got "%s".', get_debug_type($config['app'])),
            );
        }

        /** @var array<string, mixed> */
        return $config['app'];
    }

    /**
     * Scans directories for #[Property] classes and returns factory closures for container definitions.
     *
     * @param list<string> $directories Directories to scan.
     *
     * @return array<class-string, Closure(ContainerInterface, RequestedEntry): object> Map of property class names to hydration factory closures.
     */
    private function collectPropertyDefinitions(array $directories): array
    {
        $definitions = [];
        $propertyClasses = $this->loadPropertyClasses($directories);

        foreach ($propertyClasses as $propertyClass) {
            $definitions[$propertyClass] = static function (ContainerInterface $c, RequestedEntry $entry): object {
                /** @var ConfigProviderInterface $configProvider */
                $configProvider = $c->get(ConfigProviderInterface::class);

                /** @var PropertyHydratorInterface $hydrator */
                $hydrator = $c->get(PropertyHydratorInterface::class);

                /** @var class-string<object> $className */
                $className = $entry->getName();

                return $hydrator->hydrate($className, $configProvider->getConfig());
            };
        }

        return $definitions;
    }

    /**
     * Loads property class names, caching the complete discovered list to a single file.
     *
     * @param list<string> $directories Directories to scan for #[Property] classes.
     *
     * @return list<class-string> List of fully qualified property class names.
     *
     * @throws RuntimeException If the property class cache file could not be created.
     */
    private function loadPropertyClasses(array $directories): array
    {
        $appConfig = $this->getAppConfig();
        $env = is_string($appConfig['env'] ?? null) ? $appConfig['env'] : 'production';
        $isProd = EnvironmentEnum::fromString($env)->isProduction();
        $cacheDir = is_string($appConfig['cache_dir'] ?? null) ? $appConfig['cache_dir'] : null;

        if (!$isProd || $cacheDir === null) {
            return $this->scanPropertyDirectories($directories);
        }

        $cacheFile = Path::resolve($this->baseDir, $cacheDir, 'property_classes.php');

        if (file_exists($cacheFile)) {
            $cached = include $cacheFile;

            if ($this->isValidPropertyClassCache($cached)) {
                /** @var list<class-string> $cached */
                return $cached;
            }
        }

        $classes = $this->scanPropertyDirectories($directories);
        $phpContent = "<?php\n\n";
        $phpContent .= '// Generated property class cache on ' . date('Y-m-d H:i:s') . "\n";
        $phpContent .= "// DO NOT MODIFY THIS FILE DIRECTLY.\n\n";
        $phpContent .= 'return ' . var_export($classes, true) . ";\n";

        $dir = dirname($cacheFile);
        if (is_file($dir) || (!is_dir($dir) && !mkdir($dir, 0o775, true) && !is_dir($dir))) {
            throw new RuntimeException("Failed to create property class cache directory \"$dir\".");
        }

        try {
            $temporaryFile = $cacheFile . '.' . bin2hex(random_bytes(8)) . '.tmp';
        } catch (RandomException $e) {
            throw new RuntimeException('Failed to create temporary property class cache file name.', 0, $e);
        }

        if (file_put_contents($temporaryFile, $phpContent, LOCK_EX) === false) {
            throw new RuntimeException("Failed to write temporary property class cache file \"$temporaryFile\".");
        }

        if (!rename($temporaryFile, $cacheFile)) {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }

            throw new RuntimeException("Failed to move property class cache file into place at \"$cacheFile\".");
        }

        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($cacheFile, true);
        }

        return $classes;
    }

    /**
     * Scans the specified directories for classes annotated with #[Property].
     *
     * @param list<string> $directories List of directories to scan for #[Property] annotations.
     *
     * @return list<class-string> List of unique class names discovered during scanning.
     */
    private function scanPropertyDirectories(array $directories): array
    {
        $classes = [];

        foreach ($directories as $directory) {
            $classes = array_merge($classes, $this->propertyScanner->scan($directory));
        }

        return array_values(array_unique($classes));
    }

    /**
     * Checks whether the given cache payload is valid.
     *
     * @param mixed $cached Included cache payload.
     *
     * @return bool Whether the cache payload is valid.
     */
    private function isValidPropertyClassCache(mixed $cached): bool
    {
        if (!is_array($cached) || !array_is_list($cached)) {
            return false;
        }

        return array_all($cached, static fn ($className) => is_string($className) && $className !== '');
    }
}
