<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Routing;

use FastRoute;
use FastRoute\Dispatcher;
use Lucasbmmn\Framework\Application\ApplicationPathsInterface;
use Lucasbmmn\Framework\Application\Property\AppProperties;
use Lucasbmmn\Framework\Util\Path;
use Override;

/**
 * Factory that creates and configures a FastRoute Dispatcher.
 *
 * Automatically manages route compilation and caching in production environments.
 */
final readonly class RouterFactory implements RouterFactoryInterface
{
    /**
     * @param RouteLoaderInterface      $routeLoader   Route loader used to register route definitions.
     * @param AppProperties             $appProperties Application environment and cache path settings.
     * @param ApplicationPathsInterface $paths         Application paths resolver.
     */
    public function __construct(
        private RouteLoaderInterface $routeLoader,
        private AppProperties $appProperties,
        private ApplicationPathsInterface $paths,
    ) {}

    #[Override]
    public function createDispatcher(): Dispatcher
    {
        $isProd = $this->appProperties->getEnv()->isProduction();
        $cacheDir = $this->paths->resolve($this->appProperties->getCacheDir());

        if ($isProd && !is_dir($cacheDir)) {
            mkdir($cacheDir, 0o775, true);
        }

        return FastRoute\cachedDispatcher(
            $this->routeLoader->loadRoutes(...),
            [
                'cacheFile' => Path::resolve($cacheDir, 'routes.cache.php'),
                'cacheDisabled' => !$isProd,
            ],
        );
    }
}
