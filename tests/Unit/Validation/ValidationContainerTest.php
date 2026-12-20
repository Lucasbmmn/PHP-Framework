<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use DI\ContainerBuilder;
use Lucasbmmn\Framework\Infrastructure\Config\ConfigFactoryInterface;
use Lucasbmmn\Framework\Infrastructure\Container\ContainerFactory;
use Lucasbmmn\Framework\Infrastructure\Container\ModuleDefinitionScanner;
use Lucasbmmn\Framework\Property\ConfigPathResolver;
use Lucasbmmn\Framework\Property\PropertyHydrator;
use Lucasbmmn\Framework\Property\PropertyScanner;
use Lucasbmmn\Framework\Property\PropertyValueCaster;
use Lucasbmmn\Framework\Validation\RequestHydrator;
use Lucasbmmn\Framework\Validation\RequestHydratorInterface;
use Lucasbmmn\Framework\Validation\Validator;
use Lucasbmmn\Framework\Validation\ValidatorInterface;
use PHPUnit\Framework\TestCase;

final class ValidationContainerTest extends TestCase
{
    public function testValidationContainerDefinitions(): void
    {
        $definitions = require dirname(__DIR__, 3) . '/src/Validation/container.php';
        self::assertIsArray($definitions);

        $builder = new ContainerBuilder();
        $builder->useAutowiring(true);
        $builder->addDefinitions($definitions);
        $container = $builder->build();

        $validator = $container->get(ValidatorInterface::class);
        self::assertInstanceOf(Validator::class, $validator);

        $hydrator = $container->get(RequestHydratorInterface::class);
        self::assertInstanceOf(RequestHydrator::class, $hydrator);
    }

    public function testValidationServicesResolvedViaContainerFactory(): void
    {
        $configFactory = self::createStub(ConfigFactoryInterface::class);
        $configFactory->method('create')->willReturn([]);

        $factory = new ContainerFactory(
            dirname(__DIR__, 3),
            $configFactory,
            new PropertyScanner(),
            new PropertyHydrator(
                new ConfigPathResolver(),
                new PropertyValueCaster(),
            ),
            new ModuleDefinitionScanner(),
        );
        $container = $factory->create();

        $validator = $container->get(ValidatorInterface::class);
        self::assertInstanceOf(Validator::class, $validator);

        $hydrator = $container->get(RequestHydratorInterface::class);
        self::assertInstanceOf(RequestHydrator::class, $hydrator);
    }
}
