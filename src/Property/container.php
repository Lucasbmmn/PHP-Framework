<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Property\ConfigPathResolver;
use Lucasbmmn\Framework\Property\ConfigPathResolverInterface;
use Lucasbmmn\Framework\Property\PropertyHydrator;
use Lucasbmmn\Framework\Property\PropertyHydratorInterface;
use Lucasbmmn\Framework\Property\PropertyScanner;
use Lucasbmmn\Framework\Property\PropertyScannerInterface;
use Lucasbmmn\Framework\Property\PropertyValueCaster;
use Lucasbmmn\Framework\Property\PropertyValueCasterInterface;

use function DI\autowire;

return [
    ConfigPathResolverInterface::class => autowire(ConfigPathResolver::class),
    PropertyValueCasterInterface::class => autowire(PropertyValueCaster::class),
    PropertyHydratorInterface::class => autowire(PropertyHydrator::class),
    PropertyScannerInterface::class => autowire(PropertyScanner::class),
];
