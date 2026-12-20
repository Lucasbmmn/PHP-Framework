<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;
use Override;
use PhpToken;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionAttribute;
use ReflectionClass;
use SplFileInfo;

/**
 * Scans PHP source files in a directory using tokenization and reflection to discover classes marked with #[Property].
 */
final readonly class PropertyScanner implements PropertyScannerInterface
{
    #[Override]
    public function scan(string $directory): array
    {
        // Guard against non-existent or inaccessible scan directories
        if (!is_dir($directory)) {
            return [];
        }

        $propertyClasses = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory),
        );

        foreach ($iterator as $file) {
            if ($file instanceof SplFileInfo) {
                // Process only PHP source files
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $filePath = $file->getPathname();
                    $className = $this->extractClassFromFile($filePath);

                    if ($className !== null) {
                        // Load class file if not yet autoloaded into PHP runtime
                        if (!class_exists($className, false)) {
                            require_once $filePath;
                        }

                        if (class_exists($className)) {
                            $reflection = new ReflectionClass($className);
                            // Filter out non-instantiable types (interfaces, traits, enums, abstract classes)
                            if (
                                !$reflection->isAbstract()
                                && !$reflection->isInterface()
                                && !$reflection->isTrait()
                                && !$reflection->isEnum()
                            ) {
                                $attributes = $reflection->getAttributes(Property::class, ReflectionAttribute::IS_INSTANCEOF);
                                if ($attributes !== []) {
                                    /** @var class-string $className */
                                    $propertyClasses[] = $className;
                                }
                            }
                        }
                    }
                }
            }
        }

        // Return unique, re-indexed list of property class names
        return array_values(array_unique($propertyClasses));
    }

    /**
     * Extracts the fully qualified class name from a PHP source file using tokenization.
     *
     * @param string $filePath Full filesystem path to the PHP file.
     *
     * @return class-string|null Resolved class name or null if no class is declared.
     */
    private function extractClassFromFile(string $filePath): ?string
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return null;
        }

        $contents = file_get_contents($filePath);
        if ($contents === false || !str_contains($contents, 'Property')) {
            return null;
        }

        $tokens = PhpToken::tokenize($contents);
        $namespace = '';
        $class = '';

        $count = count($tokens);
        for ($i = 0; $i < $count && $class === ''; $i++) {
            if ($tokens[$i]->id === T_NAMESPACE) {
                $i++;
                while ($i < $count && $tokens[$i]->text !== ';') {
                    if (!$tokens[$i]->isIgnorable()) {
                        $namespace .= $tokens[$i]->text;
                    }
                    $i++;
                }
            } elseif ($tokens[$i]->id === T_CLASS) {
                $prev = $i - 1;
                while ($prev >= 0 && $tokens[$prev]->isIgnorable()) {
                    $prev--;
                }
                if ($prev < 0 || $tokens[$prev]->id !== T_DOUBLE_COLON) {
                    $i++;
                    while ($i < $count && $tokens[$i]->isIgnorable()) {
                        $i++;
                    }
                    if ($i < $count && $tokens[$i]->id === T_STRING) {
                        $class = $tokens[$i]->text;
                    }
                }
            }
        }

        if ($class === '') {
            return null;
        }

        /** @var class-string */
        return $namespace !== '' ? $namespace . '\\' . $class : $class;
    }
}
