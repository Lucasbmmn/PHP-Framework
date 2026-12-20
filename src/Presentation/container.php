<?php

declare(strict_types=1);

use FastRoute\Dispatcher;
use Lucasbmmn\Framework\Application\ApplicationPathsInterface;
use Lucasbmmn\Framework\Application\Property\AppProperties;
use Lucasbmmn\Framework\Presentation\Cookie\Formatter\SetCookieFormatter;
use Lucasbmmn\Framework\Presentation\Cookie\Formatter\SetCookieFormatterInterface;
use Lucasbmmn\Framework\Presentation\Cookie\ResponseCookieManager;
use Lucasbmmn\Framework\Presentation\Cookie\ResponseCookieManagerInterface;
use Lucasbmmn\Framework\Presentation\Emitter\Emitter;
use Lucasbmmn\Framework\Presentation\Emitter\EmitterInterface;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistry;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistryInterface;
use Lucasbmmn\Framework\Presentation\Middleware\AuthMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\ContainerMiddlewareResolver;
use Lucasbmmn\Framework\Presentation\Middleware\CorsMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\ErrorHandlerMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\HttpsRedirectMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\JsonBodyParserMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\MiddlewareResolverInterface;
use Lucasbmmn\Framework\Presentation\Middleware\PathPrefixMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\PipelineBuilder;
use Lucasbmmn\Framework\Presentation\Middleware\PipelineBuilderInterface;
use Lucasbmmn\Framework\Presentation\Middleware\QueryParameterParserMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\RequestIdMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\RequestLoggingMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\ResponseHeaderMiddleware;
use Lucasbmmn\Framework\Presentation\Middleware\RouterHandler;
use Lucasbmmn\Framework\Presentation\Parser\QueryParameterParser;
use Lucasbmmn\Framework\Presentation\Parser\QueryParameterParserInterface;
use Lucasbmmn\Framework\Presentation\Property\QueryParserProperties;
use Lucasbmmn\Framework\Presentation\Routing\ActionArgumentResolver;
use Lucasbmmn\Framework\Presentation\Routing\ActionArgumentResolverInterface;
use Lucasbmmn\Framework\Presentation\Routing\AttributeRouteLoader;
use Lucasbmmn\Framework\Presentation\Routing\ContainerControllerResolver;
use Lucasbmmn\Framework\Presentation\Routing\ControllerResolverInterface;
use Lucasbmmn\Framework\Presentation\Routing\RouteLoaderInterface;
use Lucasbmmn\Framework\Presentation\Routing\RouterFactory;
use Lucasbmmn\Framework\Presentation\Routing\RouterFactoryInterface;
use Lucasbmmn\Framework\Presentation\View\Formatter\HtmlResponseFormatter;
use Lucasbmmn\Framework\Presentation\View\Formatter\JsonResponseFormatter;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterInterface;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterRegistry;
use Lucasbmmn\Framework\Presentation\View\Property\SmartyProperties;
use Lucasbmmn\Framework\Presentation\View\Property\ViewProperties;
use Lucasbmmn\Framework\Presentation\View\Renderer\SmartyViewRendererEngine;
use Lucasbmmn\Framework\Presentation\View\Renderer\ViewRendererInterface;
use Lucasbmmn\Framework\Presentation\View\Renderer\ViewRendererRegistry;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Smarty\Smarty;

use function DI\autowire;
use function DI\get;

return [
    RouteLoaderInterface::class => static function (ContainerInterface $c) {
        /** @var AppProperties $appProps */
        $appProps = $c->get(AppProperties::class);

        /** @var ApplicationPathsInterface $paths */
        $paths = $c->get(ApplicationPathsInterface::class);

        /** @var LoggerInterface $logger */
        $logger = $c->get(LoggerInterface::class);

        return new AttributeRouteLoader(
            sourceDirectory: $paths->resolve($appProps->getSrcDir()),
            logger: $logger,
        );
    },

    RouterFactoryInterface::class => autowire(RouterFactory::class),

    ActionArgumentResolverInterface::class => autowire(ActionArgumentResolver::class),

    Dispatcher::class => static function (ContainerInterface $c): Dispatcher {
        /** @var RouterFactoryInterface $factory */
        $factory = $c->get(RouterFactoryInterface::class);

        return $factory->createDispatcher();
    },

    ControllerResolverInterface::class => autowire(ContainerControllerResolver::class),

    RouterHandler::class => autowire(RouterHandler::class),

    MiddlewareResolverInterface::class => autowire(ContainerMiddlewareResolver::class),

    PipelineBuilderInterface::class => static function (ContainerInterface $c): PipelineBuilderInterface {
        /** @var RequestHandlerInterface $routerHandler */
        $routerHandler = $c->get(RouterHandler::class);

        /** @var MiddlewareResolverInterface $middlewareResolver */
        $middlewareResolver = $c->get(MiddlewareResolverInterface::class);

        return new PipelineBuilder(
            fallbackHandler: $routerHandler,
            middlewareResolver: $middlewareResolver,
        )
            ->add(RequestIdMiddleware::class)
            ->add(RequestLoggingMiddleware::class)
            ->add(HttpsRedirectMiddleware::class)
            ->add(CorsMiddleware::class)
            ->add(ResponseHeaderMiddleware::class)
            ->add(ErrorHandlerMiddleware::class)
            ->add(PathPrefixMiddleware::class)
            ->add(JsonBodyParserMiddleware::class)
            ->add(QueryParameterParserMiddleware::class)
            ->add(AuthMiddleware::class);
    },

    RequestHandlerInterface::class => static function (ContainerInterface $c): RequestHandlerInterface {
        /** @var PipelineBuilderInterface $pipeline */
        $pipeline = $c->get(PipelineBuilderInterface::class);

        return $pipeline->build();
    },

    // Exception Handler Registry
    ExceptionHandlerRegistryInterface::class => autowire(ExceptionHandlerRegistry::class),

    // Pipeline Middlewares
    RequestIdMiddleware::class => autowire(RequestIdMiddleware::class),
    RequestLoggingMiddleware::class => autowire(RequestLoggingMiddleware::class),
    HttpsRedirectMiddleware::class => autowire(HttpsRedirectMiddleware::class),
    CorsMiddleware::class => autowire(CorsMiddleware::class),
    ResponseHeaderMiddleware::class => autowire(ResponseHeaderMiddleware::class),
    ErrorHandlerMiddleware::class => autowire(ErrorHandlerMiddleware::class),
    PathPrefixMiddleware::class => autowire(PathPrefixMiddleware::class),
    JsonBodyParserMiddleware::class => autowire(JsonBodyParserMiddleware::class),
    QueryParameterParserMiddleware::class => autowire(QueryParameterParserMiddleware::class),
    AuthMiddleware::class => autowire(AuthMiddleware::class),

    // Query Parameter Parser
    QueryParserProperties::class => autowire(QueryParserProperties::class),
    QueryParameterParserInterface::class => autowire(QueryParameterParser::class),

    EmitterInterface::class => autowire(Emitter::class),

    ResponseFormatterInterface::class => autowire(ResponseFormatterRegistry::class)
        ->constructorParameter('formatters', [
            get(JsonResponseFormatter::class),
            get(HtmlResponseFormatter::class),
        ]),

    Smarty::class => static function (ContainerInterface $c) {
        /** @var SmartyProperties $props */
        $props = $c->get(SmartyProperties::class);

        /** @var ApplicationPathsInterface $paths */
        $paths = $c->get(ApplicationPathsInterface::class);

        $smarty = new Smarty();
        $smarty->setTemplateDir($paths->resolve($props->getTemplateDir()));
        $smarty->setCompileDir($paths->resolve($props->getCompileDir()));

        return $smarty;
    },

    ViewRendererInterface::class => autowire(ViewRendererRegistry::class)
        ->constructorParameter('engines', [
            get(SmartyViewRendererEngine::class),
        ])
        ->constructorParameter('viewProperties', get(ViewProperties::class)),

    SetCookieFormatterInterface::class => autowire(SetCookieFormatter::class),
    ResponseCookieManagerInterface::class => autowire(ResponseCookieManager::class),
];
