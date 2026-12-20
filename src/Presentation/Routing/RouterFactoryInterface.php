<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Routing;

use FastRoute\Dispatcher;

/**
 * Factory contract for creating a FastRoute dispatcher.
 */
interface RouterFactoryInterface
{
    /**
     * Creates and configures the HTTP route dispatcher.
     *
     * @return Dispatcher FastRoute dispatcher instance.
     */
    public function createDispatcher(): Dispatcher;
}
