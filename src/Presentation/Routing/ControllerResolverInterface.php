<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Routing;

use Lucasbmmn\Framework\Exception\LogicException;

/**
 * Contract for resolving and instantiating controller instances from class names.
 */
interface ControllerResolverInterface
{
    /**
     * Resolves a controller class to an object instance.
     *
     * @param class-string $controllerClass Fully qualified controller class name.
     *
     * @return object Instantiated controller instance.
     *
     * @throws LogicException When the controller class cannot be resolved or is not an object.
     */
    public function resolve(string $controllerClass): object;
}
