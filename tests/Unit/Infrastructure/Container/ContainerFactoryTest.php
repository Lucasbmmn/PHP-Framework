<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Container;

use Lucasbmmn\Framework\Application\ApplicationPathsInterface;
use Lucasbmmn\Framework\Application\Property\AppProperties;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Exception\RuntimeException;
use Lucasbmmn\Framework\Infrastructure\Config\ConfigFactoryInterface;
use Lucasbmmn\Framework\Infrastructure\Container\ContainerFactory;
use Lucasbmmn\Framework\Infrastructure\Container\ModuleDefinitionScanner;
use Lucasbmmn\Framework\Infrastructure\Container\ModuleDefinitionScannerInterface;
use Lucasbmmn\Framework\Infrastructure\Lock\LockFactoryInterface;
use Lucasbmmn\Framework\Presentation\Routing\RouterFactoryInterface;
use Lucasbmmn\Framework\Property\ConfigPathResolver;
use Lucasbmmn\Framework\Property\PropertyHydrator;
use Lucasbmmn\Framework\Property\PropertyScanner;
use Lucasbmmn\Framework\Property\PropertyValueCaster;
use Lucasbmmn\Framework\Validation\ValidatorInterface;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;

interface AutoPaymentTestPropertiesInterface
{
    public function getSecretKey(): string;

    public function getTimeout(): int;
}

interface OverriddenPaymentTestPropertiesInterface
{
    public function getApiKey(): string;
}

final class ContainerFactoryTest extends TestCase
{
    public function testCreateContainerWithDefaultConfig(): void
    {
        $baseDir = dirname(__DIR__, 4);
        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([
            'app' => [
                'env' => 'development',
                'cache_dir' => null,
            ],
        ]);

        $factory = new ContainerFactory(
            $baseDir,
            $configFactory,
            new PropertyScanner(),
            $this->createPropertyHydrator(),
            new ModuleDefinitionScanner(),
        );
        $container = $factory->create();

        self::assertFalse($container->has('config'));
        self::assertTrue($container->has(ValidatorInterface::class));
        self::assertTrue($container->has(CacheInterface::class));
        self::assertTrue($container->has(LockFactoryInterface::class));
        self::assertTrue($container->has(RouterFactoryInterface::class));
    }

    public function testCreateContainerWithCustomConfig(): void
    {
        $baseDir = dirname(__DIR__, 4);
        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([
            'app' => [
                'env' => 'testing',
                'cache_dir' => null,
            ],
        ]);

        $factory = new ContainerFactory(
            $baseDir,
            $configFactory,
            new PropertyScanner(),
            $this->createPropertyHydrator(),
            new ModuleDefinitionScanner(),
        );
        $container = $factory->create();

        self::assertFalse($container->has('config'));
        $appProps = $container->get(AppProperties::class);
        self::assertInstanceOf(AppProperties::class, $appProps);
        self::assertSame('testing', $appProps->getEnv()->value);
    }

    public function testCreateContainerInProductionWithCompilation(): void
    {
        $tempCacheDir = sys_get_temp_dir() . '/container_cache_' . uniqid();
        mkdir($tempCacheDir, 0o777, true);

        $baseDir = dirname(__DIR__, 4);
        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([
            'app' => [
                'env' => 'production',
                'cache_dir' => $tempCacheDir,
            ],
        ]);

        $factory = new ContainerFactory(
            $baseDir,
            $configFactory,
            new PropertyScanner(),
            $this->createPropertyHydrator(),
            new ModuleDefinitionScanner(),
        );
        $container = $factory->create();

        self::assertFalse($container->has('config'));

        // Clean up compilation files
        $files = glob($tempCacheDir . '/*');
        if ($files !== false) {
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
        rmdir($tempCacheDir);
    }

    public function testCollectDefinitionsMergesExternalAppDefinitions(): void
    {
        $tempAppDir = sys_get_temp_dir() . '/temp_app_' . uniqid();
        $moduleDir = $tempAppDir . '/src/TestModule';
        mkdir($moduleDir, 0o777, true);

        $containerFile = $moduleDir . '/container.php';
        file_put_contents($containerFile, '<?php return ["custom.external.service" => "external_instance"];');

        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([]);

        $factory = new ContainerFactory(
            $tempAppDir,
            $configFactory,
            new PropertyScanner(),
            $this->createPropertyHydrator(),
            new ModuleDefinitionScanner(),
        );
        $definitions = $factory->collectDefinitions();

        self::assertArrayHasKey('custom.external.service', $definitions);
        self::assertSame('external_instance', $definitions['custom.external.service']);

        unlink($containerFile);
        rmdir($moduleDir);
        rmdir($tempAppDir . '/src');
        rmdir($tempAppDir);
    }

    public function testCollectDefinitions(): void
    {
        $baseDir = dirname(__DIR__, 4);
        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([]);

        $factory = new ContainerFactory(
            $baseDir,
            $configFactory,
            new PropertyScanner(),
            $this->createPropertyHydrator(),
            new ModuleDefinitionScanner(),
        );
        $definitions = $factory->collectDefinitions();

        self::assertArrayNotHasKey('config', $definitions);
        self::assertArrayNotHasKey('base_dir', $definitions);
        self::assertArrayNotHasKey('app.root_dir', $definitions);
        self::assertArrayHasKey(ApplicationPathsInterface::class, $definitions);
        self::assertArrayHasKey(ValidatorInterface::class, $definitions);
        self::assertArrayHasKey(CacheInterface::class, $definitions);
        self::assertArrayHasKey(LockFactoryInterface::class, $definitions);
        self::assertArrayHasKey(RouterFactoryInterface::class, $definitions);
    }

    public function testAutoDiscoveredPropertyClassesAreAvailableInContainer(): void
    {
        $tempAppDir = sys_get_temp_dir() . '/temp_prop_app_' . uniqid();
        $moduleDir = $tempAppDir . '/src/Payment';
        mkdir($moduleDir, 0o777, true);

        $propertyClassFile = $moduleDir . '/AutoPaymentProperties.php';
        file_put_contents($propertyClassFile, <<<'PHP'
            <?php
            namespace Tests\TempApp\Payment;

            use Lucasbmmn\Framework\Property\Attribute\Property;
            use Tests\Unit\Infrastructure\Container\AutoPaymentTestPropertiesInterface;

            #[Property('auto-payment')]
            final readonly class AutoPaymentProperties implements AutoPaymentTestPropertiesInterface
            {
                public function __construct(
                    #[Property('secret-key')]
                    private string $secretKey,
                    private int $timeout = 30,
                ) {}

                public function getSecretKey(): string
                {
                    return $this->secretKey;
                }

                public function getTimeout(): int
                {
                    return $this->timeout;
                }
            }
            PHP);

        require_once $propertyClassFile;

        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([
            'auto-payment' => [
                'secret-key' => 'sk_auto_999',
                'timeout' => 45,
            ],
            'app' => [
                'env' => 'development',
                'cache_dir' => null,
            ],
        ]);

        $factory = new ContainerFactory(
            $tempAppDir,
            $configFactory,
            new PropertyScanner(),
            $this->createPropertyHydrator(),
            new ModuleDefinitionScanner(),
        );
        $container = $factory->create();

        self::assertTrue($container->has('Tests\TempApp\Payment\AutoPaymentProperties'));

        $props = $container->get('Tests\TempApp\Payment\AutoPaymentProperties');
        self::assertInstanceOf(AutoPaymentTestPropertiesInterface::class, $props);
        self::assertSame('sk_auto_999', $props->getSecretKey());
        self::assertSame(45, $props->getTimeout());

        unlink($propertyClassFile);
        rmdir($moduleDir);
        rmdir($tempAppDir . '/src');
        rmdir($tempAppDir);
    }

    public function testManualContainerDefinitionsOverrideAutoDiscoveredProperties(): void
    {
        $tempAppDir = sys_get_temp_dir() . '/temp_prop_override_' . uniqid();
        $moduleDir = $tempAppDir . '/src/OverridePayment';
        mkdir($moduleDir, 0o777, true);

        $propertyClassFile = $moduleDir . '/OverriddenPaymentProperties.php';
        file_put_contents($propertyClassFile, <<<'PHP'
            <?php
            namespace Tests\TempApp\OverridePayment;

            use Lucasbmmn\Framework\Property\Attribute\Property;
            use Tests\Unit\Infrastructure\Container\OverriddenPaymentTestPropertiesInterface;

            #[Property('overridden-payment')]
            final readonly class OverriddenPaymentProperties implements OverriddenPaymentTestPropertiesInterface
            {
                public function __construct(
                    private string $apiKey = 'auto_discovered',
                ) {}

                public function getApiKey(): string
                {
                    return $this->apiKey;
                }
            }
            PHP);

        require_once $propertyClassFile;

        $containerFile = $moduleDir . '/container.php';
        file_put_contents($containerFile, <<<'PHP'
            <?php
            use Tests\TempApp\OverridePayment\OverriddenPaymentProperties;

            return [
                OverriddenPaymentProperties::class => fn() => new OverriddenPaymentProperties(apiKey: 'manual_override_key'),
            ];
            PHP);

        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([
            'overridden-payment' => [
                'api_key' => 'config_key',
            ],
            'app' => [
                'env' => 'development',
                'cache_dir' => null,
            ],
        ]);

        $factory = new ContainerFactory(
            $tempAppDir,
            $configFactory,
            new PropertyScanner(),
            $this->createPropertyHydrator(),
            new ModuleDefinitionScanner(),
        );
        $container = $factory->create();

        $props = $container->get('Tests\TempApp\OverridePayment\OverriddenPaymentProperties');
        self::assertInstanceOf(OverriddenPaymentTestPropertiesInterface::class, $props);
        self::assertSame('manual_override_key', $props->getApiKey());

        unlink($containerFile);
        unlink($propertyClassFile);
        rmdir($moduleDir);
        rmdir($tempAppDir . '/src');
        rmdir($tempAppDir);
    }

    public function testConfigIsLoadedLazily(): void
    {
        $baseDir = dirname(__DIR__, 4);
        $configFactory = $this->createMock(ConfigFactoryInterface::class);
        $configFactory->expects(self::never())->method('create');

        $_ = new ContainerFactory(
            $baseDir,
            $configFactory,
            new PropertyScanner(),
            $this->createPropertyHydrator(),
            new ModuleDefinitionScanner(),
        );
    }

    public function testCreateContainerInProductionCreatesPropertyClassCache(): void
    {
        $tempCacheDir = sys_get_temp_dir() . '/property_classes_cache_' . uniqid();
        mkdir($tempCacheDir, 0o777, true);

        $baseDir = dirname(__DIR__, 4);
        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([
            'app' => [
                'env' => 'production',
                'cache_dir' => $tempCacheDir,
            ],
        ]);

        $factory = new ContainerFactory(
            $baseDir,
            $configFactory,
            new PropertyScanner(),
            $this->createPropertyHydrator(),
            new ModuleDefinitionScanner(),
        );

        $factory->create();

        $cacheFile = $tempCacheDir . '/property_classes.php';

        self::assertFileExists($cacheFile);

        $cached = require $cacheFile;

        self::assertIsArray($cached);
        self::assertContains(AppProperties::class, $cached);

        $files = glob($tempCacheDir . '/*');
        if ($files !== false) {
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }

        rmdir($tempCacheDir);
    }

    public function testCreateThrowsRuntimeExceptionOnBuildFailure(): void
    {
        $baseDir = dirname(__DIR__, 4);
        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([
            'app' => [
                'env' => 'production',
                'cache_dir' => __FILE__,
            ],
        ]);

        $factory = new ContainerFactory(
            $baseDir,
            $configFactory,
            new PropertyScanner(),
            $this->createPropertyHydrator(),
            new ModuleDefinitionScanner(),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs('Failed to create property class cache directory "' . __FILE__ . '".');
        $factory->create();
    }

    public function testApplicationPathsDefinitions(): void
    {
        $baseDir = dirname(__DIR__, 4);
        $factory = new ContainerFactory(
            baseDir: $baseDir,
            configFactory: self::createStub(ConfigFactoryInterface::class),
            propertyScanner: new PropertyScanner(),
            propertyHydrator: $this->createPropertyHydrator(),
            moduleDefinitionScanner: new ModuleDefinitionScanner(),
        );

        $definitions = $factory->collectDefinitions();
        self::assertArrayHasKey(ApplicationPathsInterface::class, $definitions);
        self::assertArrayNotHasKey('base_dir', $definitions);
        self::assertArrayNotHasKey('app.root_dir', $definitions);

        $container = $factory->create();

        /** @var ApplicationPathsInterface $paths */
        $paths = $container->get(ApplicationPathsInterface::class);
        self::assertSame($baseDir, $paths->getBaseDir());
        self::assertFalse($container->has('base_dir'));
        self::assertFalse($container->has('app.root_dir'));
    }

    public function testCustomModuleDefinitionScannerCanBeInjected(): void
    {
        $baseDir = dirname(__DIR__, 4);
        $mockScanner = $this->createMock(ModuleDefinitionScannerInterface::class);
        $mockScanner->expects(self::atLeastOnce())
            ->method('scan')
            ->willReturn(['mock.service.key' => 'mock_service_value']);

        $factory = new ContainerFactory(
            baseDir: $baseDir,
            configFactory: self::createStub(ConfigFactoryInterface::class),
            propertyScanner: new PropertyScanner(),
            propertyHydrator: $this->createPropertyHydrator(),
            moduleDefinitionScanner: $mockScanner,
        );

        $definitions = $factory->collectDefinitions();
        self::assertArrayHasKey('mock.service.key', $definitions);
        self::assertSame('mock_service_value', $definitions['mock.service.key']);
    }

    public function testCreateThrowsWhenAppConfigIsNotArray(): void
    {
        $baseDir = dirname(__DIR__, 4);
        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([
            'app' => 'invalid_not_an_array',
        ]);

        $factory = new ContainerFactory(
            baseDir: $baseDir,
            configFactory: $configFactory,
            propertyScanner: new PropertyScanner(),
            propertyHydrator: $this->createPropertyHydrator(),
            moduleDefinitionScanner: new ModuleDefinitionScanner(),
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('Configuration key "app" must be an array, got "string".');
        $factory->create();
    }

    /**
     * Instantiates a PropertyHydrator with standard dependencies for testing.
     *
     * @return PropertyHydrator Configured hydrator instance.
     */
    private function createPropertyHydrator(): PropertyHydrator
    {
        return new PropertyHydrator(
            new ConfigPathResolver(),
            new PropertyValueCaster(),
        );
    }
}
