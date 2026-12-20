<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Routing;

use FastRoute\RouteCollector;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Override;
use Psr\Log\LoggerInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use SplFileInfo;

/**
 * Route loader that discovers and registers HTTP routes by inspecting controller classes for Route attributes.
 *
 * Recursively scans PHP files in the source directory, derives class names from file paths,
 * and registers class-level and method-level Route attributes into the FastRoute collector.
 */
final readonly class AttributeRouteLoader implements RouteLoaderInterface
{
    /**
     * @param string          $sourceDirectory Directory containing controller classes (e.g. /path/to/src).
     * @param LoggerInterface $logger          PSR-3 logger instance.
     * @param string          $baseNamespace   Root namespace for the directory (defaults to 'App').
     */
    public function __construct(
        private string $sourceDirectory,
        private LoggerInterface $logger,
        private string $baseNamespace = 'App',
    ) {}

    #[Override]
    public function loadRoutes(RouteCollector $collector): void
    {
        if (is_dir($this->sourceDirectory)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($this->sourceDirectory),
            );

            foreach ($iterator as $file) {
                if ($file instanceof SplFileInfo && $file->isFile() && $file->getExtension() === 'php') {
                    $className = $this->resolveClassName($file->getPathname());
                    if ($className !== null && class_exists($className)) {
                        $this->registerClassRoutes($collector, $className);
                    }
                }
            }
        }
    }

    /**
     * Inspects a controller class for Route attributes and registers them with the collector.
     *
     * @param RouteCollector $collector FastRoute route collector instance.
     * @param class-string   $className Controller class to inspect.
     *
     * @throws InvalidArgumentException When the controller class cannot be reflected.
     */
    public function registerClassRoutes(RouteCollector $collector, string $className): void
    {
        if (!class_exists($className) && !interface_exists($className) && !trait_exists($className) && !enum_exists($className)) {
            throw new InvalidArgumentException("Cannot reflect controller class '$className': Class \"$className\" does not exist");
        }

        $reflectionClass = new ReflectionClass($className);

        if (!$reflectionClass->isAbstract() && !$reflectionClass->isInterface() && !$reflectionClass->isTrait() && !$reflectionClass->isEnum()) {
            $classPrefix = '';
            $classRouteAttributes = $reflectionClass->getAttributes(Route::class, ReflectionAttribute::IS_INSTANCEOF);
            if ($classRouteAttributes !== []) {
                /** @var Route $classRoute */
                $classRoute = $classRouteAttributes[0]->newInstance();
                $classPrefix = $classRoute->getPath();
            }

            $methods = $reflectionClass->getMethods(ReflectionMethod::IS_PUBLIC);
            foreach ($methods as $method) {
                $methodRouteAttributes = $method->getAttributes(Route::class, ReflectionAttribute::IS_INSTANCEOF);
                foreach ($methodRouteAttributes as $routeAttribute) {
                    /** @var Route $route */
                    $route = $routeAttribute->newInstance();
                    $fullPath = $this->combinePaths($classPrefix, $route->getPath());

                    foreach ($route->getMethods() as $httpMethod) {
                        $collector->addRoute($httpMethod, $fullPath, [$className, $method->getName()]);
                        $this->logger->debug('Registered attribute route', [
                            'method' => $httpMethod,
                            'path' => $fullPath,
                            'controller' => $className,
                            'action' => $method->getName(),
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Resolves a fully qualified class name from a file path based on source directory and base namespace.
     *
     * @param string $filePath Full path to the PHP source file.
     *
     * @return class-string|null Fully qualified class name, or null if outside the source directory.
     */
    private function resolveClassName(string $filePath): ?string
    {
        $realSourceDir = realpath($this->sourceDirectory);
        $realFilePath = realpath($filePath);

        if ($realSourceDir === false || $realFilePath === false) {
            return null;
        }

        $normalizedSourceDir = rtrim(str_replace('\\', '/', $realSourceDir), '/');
        $normalizedFilePath = str_replace('\\', '/', $realFilePath);

        if (!str_starts_with(strtolower($normalizedFilePath), strtolower($normalizedSourceDir))) {
            return null;
        }

        $relativePath = substr($normalizedFilePath, strlen($normalizedSourceDir));
        $relativePath = ltrim($relativePath, '/');
        $classPath = substr($relativePath, 0, -4); // remove .php

        $subNamespace = str_replace('/', '\\', $classPath);

        /** @var class-string */
        return $this->baseNamespace . '\\' . $subNamespace;
    }

    /**
     * Combines a class prefix and an action route path into a normalized URI path.
     *
     * @param string $prefix Class-level path prefix.
     * @param string $path   Method-level route path.
     *
     * @return string Normalized combined path starting with a forward slash.
     */
    private function combinePaths(string $prefix, string $path): string
    {
        $prefix = trim($prefix, '/');
        $path = trim($path, '/');

        if ($prefix === '' && $path === '') {
            return '/';
        }
        if ($prefix === '') {
            return "/$path";
        }
        if ($path === '') {
            return "/$prefix";
        }

        return "/$prefix/$path";
    }
}
