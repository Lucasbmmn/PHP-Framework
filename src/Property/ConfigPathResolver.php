<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Property;

use Override;

/**
 * Resolves dot-notated configuration keys and scopes configurations to class prefixes.
 */
final readonly class ConfigPathResolver implements ConfigPathResolverInterface
{
    #[Override]
    public function resolveClassScope(array $config, ?string $classPrefix): array
    {
        // If no class prefix is configured, retain the full configuration tree
        if ($classPrefix === null || $classPrefix === '') {
            return $config;
        }

        $found = false;
        $scoped = $this->getValueByPath($config, $classPrefix, $found);

        // Fall back to original config if the scoped prefix path does not exist or is not an array
        if ($found && is_array($scoped)) {
            /** @var array<string, mixed> $scoped */
            $result = $scoped;
        } else {
            $result = $config;
        }

        return $result;
    }

    #[Override]
    public function getValueByPath(array $data, string $path, bool &$found): mixed
    {
        // Check for direct literal key match before splitting on dots
        if (array_key_exists($path, $data)) {
            $found = true;

            return $data[$path];
        }

        // Traverse nested segments separated by dots
        $segments = explode('.', $path);
        $current = $data;
        $valid = true;

        foreach ($segments as $segment) {
            if ($valid && is_array($current) && array_key_exists($segment, $current)) {
                $current = $current[$segment];
            } else {
                $valid = false;
                $current = null;
            }
        }

        $found = $valid;

        return $current;
    }
}
