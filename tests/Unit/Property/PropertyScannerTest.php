<?php

declare(strict_types=1);

namespace Tests\Unit\Property;

use Lucasbmmn\Framework\Property\PropertyScanner;
use Override;
use PHPUnit\Framework\TestCase;

final class PropertyScannerTest extends TestCase
{
    private string $tempDir;
    private PropertyScanner $scanner;

    #[Override]
    protected function setUp(): void
    {
        $this->scanner = new PropertyScanner();
        $this->tempDir = sys_get_temp_dir() . '/property_scanner_test_' . uniqid();
        mkdir($this->tempDir . '/SubDir', 0o777, true);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    public function testScanDiscoversOnlyInstantiableClassesWithPropertyAttribute(): void
    {
        // 1. Valid class with #[Property]
        file_put_contents($this->tempDir . '/ValidProperties.php', <<<'PHP'
            <?php
            namespace Tests\Unit\Property\Fixtures;
            use Lucasbmmn\Framework\Property\Attribute\Property;

            #[Property('valid')]
            final class ValidProperties {}
            PHP);

        // 2. Subfolder valid class with #[Property]
        file_put_contents($this->tempDir . '/SubDir/NestedValidProperties.php', <<<'PHP'
            <?php
            namespace Tests\Unit\Property\Fixtures\SubDir;
            use Lucasbmmn\Framework\Property\Attribute\Property;

            #[Property]
            final readonly class NestedValidProperties {}
            PHP);

        // 3. Class without #[Property]
        file_put_contents($this->tempDir . '/UnannotatedClass.php', <<<'PHP'
            <?php
            namespace Tests\Unit\Property\Fixtures;

            final class UnannotatedClass {}
            PHP);

        // 4. Abstract class with #[Property]
        file_put_contents($this->tempDir . '/AbstractProperties.php', <<<'PHP'
            <?php
            namespace Tests\Unit\Property\Fixtures;
            use Lucasbmmn\Framework\Property\Attribute\Property;

            #[Property('abstract')]
            abstract class AbstractProperties {}
            PHP);

        // 5. Interface
        file_put_contents($this->tempDir . '/SomeInterface.php', <<<'PHP'
            <?php
            namespace Tests\Unit\Property\Fixtures;

            interface SomeInterface {}
            PHP);

        // 6. Trait
        file_put_contents($this->tempDir . '/SomeTrait.php', <<<'PHP'
            <?php
            namespace Tests\Unit\Property\Fixtures;

            trait SomeTrait {}
            PHP);

        // 7. Enum with #[Property]
        file_put_contents($this->tempDir . '/SomeEnumProperties.php', <<<'PHP'
            <?php
            namespace Tests\Unit\Property\Fixtures;
            use Lucasbmmn\Framework\Property\Attribute\Property;

            #[Property('enum')]
            enum SomeEnumProperties: string {
                case Alpha = 'alpha';
            }
            PHP);

        // 8. File referencing ::class before class declaration
        file_put_contents($this->tempDir . '/DoubleColonProperties.php', <<<'PHP'
            <?php
            namespace Tests\Unit\Property\Fixtures;
            use Lucasbmmn\Framework\Property\Attribute\Property;

            $dummy = \stdClass::class;

            #[Property('double_colon')]
            final class DoubleColonProperties {}
            PHP);

        // 9. File containing 'Property' string but no class declaration
        file_put_contents($this->tempDir . '/NoClassFile.php', <<<'PHP'
            <?php
            // Just a procedural file referencing Property
            $foo = 'Property';
            PHP);

        // 10. Global namespace class with #[Property]
        file_put_contents($this->tempDir . '/GlobalNamespaceProperties.php', <<<'PHP'
            <?php
            use Lucasbmmn\Framework\Property\Attribute\Property;

            #[Property('global')]
            final class GlobalNamespaceProperties {}
            PHP);

        // 11. File without 'Property' keyword at all
        file_put_contents($this->tempDir . '/NoPropertyKeywordFile.php', <<<'PHP'
            <?php
            namespace MyCustomApp\Services;

            final class SimpleService {}
            PHP);

        // 12. Anonymous class with Property keyword
        file_put_contents($this->tempDir . '/AnonymousClass.php', <<<'PHP'
            <?php
            use Lucasbmmn\Framework\Property\Attribute\Property;

            $anon = new #[Property('anon')] class {};
            PHP);

        $discovered = $this->scanner->scan($this->tempDir);

        self::assertContains('Tests\Unit\Property\Fixtures\ValidProperties', $discovered);
        self::assertContains('Tests\Unit\Property\Fixtures\SubDir\NestedValidProperties', $discovered);
        self::assertContains('Tests\Unit\Property\Fixtures\DoubleColonProperties', $discovered);
        self::assertContains('GlobalNamespaceProperties', $discovered);
        self::assertNotContains('Tests\Unit\Property\Fixtures\UnannotatedClass', $discovered);
        self::assertNotContains('Tests\Unit\Property\Fixtures\AbstractProperties', $discovered);
        self::assertNotContains('Tests\Unit\Property\Fixtures\SomeInterface', $discovered);
        self::assertNotContains('Tests\Unit\Property\Fixtures\SomeTrait', $discovered);
        self::assertNotContains('Tests\Unit\Property\Fixtures\SomeEnumProperties', $discovered);
    }

    public function testScanReturnsEmptyArrayForNonExistentDirectory(): void
    {
        $result = $this->scanner->scan('/non/existent/dir/' . uniqid());
        self::assertSame([], $result);
    }

    /**
     * Recursively deletes a temporary directory and its contents.
     *
     * @param string $dir Path to the directory to remove.
     */
    private function removeDirectory(string $dir): void
    {
        if (is_dir($dir)) {
            $scanned = scandir($dir);
            $files = array_diff($scanned !== false ? $scanned : [], ['.', '..']);
            foreach ($files as $file) {
                $path = $dir . '/' . $file;
                is_dir($path) ? $this->removeDirectory($path) : unlink($path);
            }
            rmdir($dir);
        }
    }
}
