<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation;

use DateTimeZone;
use DI\ContainerBuilder;
use GuzzleHttp\Psr7\HttpFactory;
use Lucasbmmn\Framework\Application\ApplicationPaths;
use Lucasbmmn\Framework\Application\ApplicationPathsInterface;
use Lucasbmmn\Framework\Application\Property\AppProperties;
use Lucasbmmn\Framework\Infrastructure\Clock\SystemClock;
use Lucasbmmn\Framework\Infrastructure\Config\Enum\EnvironmentEnum;
use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProvider;
use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProviderInterface;
use Lucasbmmn\Framework\Presentation\Cookie\Formatter\SetCookieFormatterInterface;
use Lucasbmmn\Framework\Presentation\Cookie\ResponseCookieManagerInterface;
use Lucasbmmn\Framework\Presentation\Emitter\EmitterInterface;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistryInterface;
use Lucasbmmn\Framework\Presentation\Middleware\PipelineBuilderInterface;
use Lucasbmmn\Framework\Presentation\Middleware\QueryParameterParserMiddleware;
use Lucasbmmn\Framework\Presentation\Parser\QueryParameterParserInterface;
use Lucasbmmn\Framework\Presentation\Property\QueryParserProperties;
use Lucasbmmn\Framework\Presentation\Property\RoutingProperties;
use Lucasbmmn\Framework\Presentation\Routing\RouteLoaderInterface;
use Lucasbmmn\Framework\Presentation\Routing\RouterFactoryInterface;
use Lucasbmmn\Framework\Presentation\View\Formatter\ResponseFormatterInterface;
use Lucasbmmn\Framework\Presentation\View\Property\SmartyProperties;
use Lucasbmmn\Framework\Presentation\View\Property\ViewProperties;
use Lucasbmmn\Framework\Presentation\View\Renderer\ViewRendererInterface;
use Lucasbmmn\Framework\Security\Authentication\AuthenticatorInterface;
use Lucasbmmn\Framework\Security\Property\CorsProperties;
use Lucasbmmn\Framework\Security\Property\HttpsProperties;
use Lucasbmmn\Framework\Security\Property\SecurityProperties;
use Lucasbmmn\Framework\Validation\RequestHydratorInterface;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Smarty\Smarty;

final class PresentationContainerTest extends TestCase
{
    public function testPresentationContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Presentation/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            ApplicationPathsInterface::class => new ApplicationPaths(dirname(__DIR__, 3)),
            'config' => [
                'routing' => [
                    'path_prefix' => '/api',
                    'route_query_param' => 'url',
                ],
                'app' => [
                    'src_dir' => dirname(__DIR__, 3) . '/src',
                ],
                'view' => [
                    'error_templates' => [404 => '404'],
                ],
            ],
            RoutingProperties::class => new RoutingProperties('/api'),
            ViewProperties::class => new ViewProperties([404 => '404']),
            SmartyProperties::class => new SmartyProperties('templates', 'var/cache/smarty'),
            LoggerInterface::class => new NullLogger(),
            ResponseFactoryInterface::class => new HttpFactory(),
            StreamFactoryInterface::class => new HttpFactory(),
            RequestIdProviderInterface::class => new RequestIdProvider(),
            AuthenticatorInterface::class => self::createStub(AuthenticatorInterface::class),
            SecurityProperties::class => new SecurityProperties(
                defaultRequired: true,
                whitelist: [],
                blacklist: [],
            ),
            CorsProperties::class => new CorsProperties('*', 'GET', '*'),
            HttpsProperties::class => new HttpsProperties(),
            QueryParserProperties::class => new QueryParserProperties(),
            AppProperties::class => new AppProperties(EnvironmentEnum::DEVELOPMENT, true),
            RequestHydratorInterface::class => self::createStub(RequestHydratorInterface::class),
            ClockInterface::class => new SystemClock(new DateTimeZone('UTC')),
        ]);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        self::assertInstanceOf(EmitterInterface::class, $container->get(EmitterInterface::class));
        self::assertInstanceOf(RouteLoaderInterface::class, $container->get(RouteLoaderInterface::class));
        self::assertInstanceOf(RouterFactoryInterface::class, $container->get(RouterFactoryInterface::class));
        self::assertInstanceOf(ResponseFormatterInterface::class, $container->get(ResponseFormatterInterface::class));
        self::assertInstanceOf(ViewRendererInterface::class, $container->get(ViewRendererInterface::class));
        self::assertInstanceOf(RequestHandlerInterface::class, $container->get(RequestHandlerInterface::class));
        self::assertInstanceOf(PipelineBuilderInterface::class, $container->get(PipelineBuilderInterface::class));
        self::assertInstanceOf(SetCookieFormatterInterface::class, $container->get(SetCookieFormatterInterface::class));
        self::assertInstanceOf(ResponseCookieManagerInterface::class, $container->get(ResponseCookieManagerInterface::class));
        self::assertInstanceOf(QueryParameterParserInterface::class, $container->get(QueryParameterParserInterface::class));
        self::assertInstanceOf(QueryParameterParserMiddleware::class, $container->get(QueryParameterParserMiddleware::class));
        self::assertInstanceOf(ExceptionHandlerRegistryInterface::class, $container->get(ExceptionHandlerRegistryInterface::class));
    }

    public function testPresentationContainerWithApplicationPathsBound(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Presentation/container.php';
        self::assertIsArray($definitions);
        $customBaseDir = sys_get_temp_dir() . '/test_presentation_base_' . uniqid();
        mkdir($customBaseDir . '/src', 0o777, true);
        mkdir($customBaseDir . '/templates', 0o777, true);
        mkdir($customBaseDir . '/cache', 0o777, true);

        try {
            $builder = new ContainerBuilder();
            $builder->addDefinitions([
                ApplicationPathsInterface::class => new ApplicationPaths($customBaseDir),
                AppProperties::class => new AppProperties(EnvironmentEnum::DEVELOPMENT, true, srcDir: 'src'),
                SmartyProperties::class => new SmartyProperties('templates', 'cache'),
                LoggerInterface::class => new NullLogger(),
            ]);
            $builder->addDefinitions($definitions);
            $container = $builder->build();

            $routeLoader = $container->get(RouteLoaderInterface::class);
            self::assertInstanceOf(RouteLoaderInterface::class, $routeLoader);

            $smarty = $container->get(Smarty::class);
            self::assertInstanceOf(Smarty::class, $smarty);
            $templateDirs = $smarty->getTemplateDir();
            self::assertIsArray($templateDirs);
            $templateDir = $templateDirs[0] ?? null;
            self::assertIsString($templateDir);
            self::assertStringContainsString('templates', $templateDir);
        } finally {
            if (is_dir($customBaseDir . '/src')) {
                rmdir($customBaseDir . '/src');
            }
            if (is_dir($customBaseDir . '/templates')) {
                rmdir($customBaseDir . '/templates');
            }
            if (is_dir($customBaseDir . '/cache')) {
                rmdir($customBaseDir . '/cache');
            }
            if (is_dir($customBaseDir)) {
                rmdir($customBaseDir);
            }
        }
    }
}
