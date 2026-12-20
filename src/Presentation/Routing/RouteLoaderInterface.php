<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Routing;

use FastRoute\RouteCollector;
use Lucasbmmn\Framework\Exception\InvalidArgumentException;

/**
 * Contract for loading route definitions into a FastRoute route collector.
 */
interface RouteLoaderInterface
{
    /**
     * Loads registered routes into the provided route collector.
     *
     * @param RouteCollector $collector Target route collector.
     *
     * @throws InvalidArgumentException When a discovered controller class cannot be reflected.
     */
    public function loadRoutes(RouteCollector $collector): void;
}
