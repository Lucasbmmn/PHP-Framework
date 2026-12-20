<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Property;

/**
 * Contract for resolving configuration paths and scopes from nested arrays.
 */
interface ConfigPathResolverInterface
{
    /**
     * Scopes a configuration array to a class prefix path if configured.
     *
     * @param array<string, mixed> $config      Full configuration array.
     * @param string|null          $classPrefix Dot-notated configuration prefix path.
     *
     * @return array<string, mixed> Scoped configuration array or original configuration.
     */
    public function resolveClassScope(array $config, ?string $classPrefix): array;

    /**
     * Resolves a value from a nested array using dot-separated keys.
     *
     * @param array<string, mixed> $data  Configuration data to traverse.
     * @param string               $path  Dot-separated or literal key path.
     * @param bool                 $found Output flag indicating if the path was resolved.
     *
     * @return mixed Value at the path or null if not found.
     */
    public function getValueByPath(array $data, string $path, bool &$found): mixed;
}
