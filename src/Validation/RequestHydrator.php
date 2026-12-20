<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Validation;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Override;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionClass;

/**
 * Binds HTTP request query and body payloads into DTO instances and triggers constraint validation.
 */
final readonly class RequestHydrator implements RequestHydratorInterface
{
    /**
     * @param ValidatorInterface $validator Validator instance used to validate hydrated DTO instances.
     */
    public function __construct(
        private ValidatorInterface $validator,
    ) {}

    #[Override]
    public function hydrateAndValidate(ServerRequestInterface $request, string $dtoClass): object
    {
        // For GET/DELETE use query parameters; for other methods merge parsed body with query params
        $data = match (strtoupper($request->getMethod())) {
            'GET', 'DELETE' => $request->getQueryParams(),
            default => (array) ($request->getParsedBody() ?? []) + $request->getQueryParams(),
        };

        if (!class_exists($dtoClass)) {
            throw new InvalidArgumentException("Cannot reflect DTO class '$dtoClass': Class \"$dtoClass\" does not exist");
        }

        // Prefer static fromArray factory method if provided by the DTO
        if (method_exists($dtoClass, 'fromArray')) {
            $dto = $dtoClass::fromArray($data);
        } else {
            $reflection = new ReflectionClass($dtoClass);

            // Bind matching constructor parameters from the payload
            $constructor = $reflection->getConstructor();
            if ($constructor !== null) {
                $params = [];
                foreach ($constructor->getParameters() as $param) {
                    $name = $param->getName();
                    if (array_key_exists($name, $data)) {
                        $params[$name] = $data[$name];
                    } elseif ($param->isDefaultValueAvailable()) {
                        $params[$name] = $param->getDefaultValue();
                    }
                }
                $dto = new $dtoClass(...$params);
            } else {
                $dto = new $dtoClass();
            }
        }

        if (!$dto instanceof $dtoClass) {
            throw new InvalidArgumentException("Expected instance of '$dtoClass', got " . get_debug_type($dto));
        }

        // Validate constraint attributes on the hydrated DTO, throwing on violations
        $this->validator->validateOrThrow($dto);

        return $dto;
    }
}
