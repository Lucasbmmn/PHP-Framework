<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Property;

/**
 * Contract for discovering classes annotated with the Property attribute within a directory tree.
 */
interface PropertyScannerInterface
{
    /**
     * Scans the specified directory recursively for instantiable classes annotated with #[Property].
     *
     * @param string $directory Filesystem directory path to scan recursively.
     *
     * @return list<class-string> List of fully qualified class names annotated with Property.
     */
    public function scan(string $directory): array;
}
