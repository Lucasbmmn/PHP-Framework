<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Extension;

use Lucasbmmn\Framework\Application\ApplicationBuilder;
use NoDiscard;

/**
 * Contract for modular framework extensions that configure the application builder.
 *
 * Extensions can register container service definitions, customize the middleware
 * pipeline, map domain exceptions, or configure application kernel settings.
 */
interface ExtensionInterface
{
    /**
     * Configures the application builder with the extension's services, middleware, or settings.
     *
     * @param ApplicationBuilder $builder The application builder instance to configure.
     *
     * @return ApplicationBuilder The configured application builder instance.
     */
    #[NoDiscard]
    public function register(ApplicationBuilder $builder): ApplicationBuilder;
}
