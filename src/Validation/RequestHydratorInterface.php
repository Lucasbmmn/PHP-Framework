<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Validation\Exception\ValidationException;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Contract for binding HTTP request parameters into strongly typed DTOs and validating constraints.
 */
interface RequestHydratorInterface
{
    /**
     * Hydrates request data into a DTO and validates its attributes.
     *
     * @template T of object
     *
     * @param ServerRequestInterface $request  Current HTTP server request.
     * @param class-string<T>        $dtoClass Target DTO class name.
     *
     * @return T Instantiated and validated DTO instance.
     *
     * @throws ValidationException      If hydrated object violates constraints.
     * @throws InvalidArgumentException If the DTO class cannot be reflected.
     */
    public function hydrateAndValidate(ServerRequestInterface $request, string $dtoClass): object;
}
