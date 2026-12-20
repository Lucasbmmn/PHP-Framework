<?php

declare(strict_types=1);

use Lucasbmmn\Framework\Validation\RequestHydrator;
use Lucasbmmn\Framework\Validation\RequestHydratorInterface;
use Lucasbmmn\Framework\Validation\Validator;
use Lucasbmmn\Framework\Validation\ValidatorInterface;

use function DI\autowire;

return [
    ValidatorInterface::class => autowire(Validator::class),
    RequestHydratorInterface::class => autowire(RequestHydrator::class),
];
