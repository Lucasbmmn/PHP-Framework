<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Container;

use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Infrastructure\Container\ModuleDefinitionScanner;
use Override;
use PHPUnit\Framework\TestCase;

final class ModuleDefinitionScannerTest extends TestCase
{
    private string $tempDir;

    #[Override]
    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/module_scanner_test_' . uniqid();
        mkdir($this->tempDir, 0o777, true);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->deleteDirectory($this->tempDir);
    }

    public function testScanReturnsEmptyArrayWhenDirectoryDoesNotExist(): void
    {
        $scanner = new ModuleDefinitionScanner();
        self::assertSame([], $scanner->scan($this->tempDir . '/non_existent_dir'));
    }

    public function testScanReturnsEmptyArrayWhenNoContainerFilesFound(): void
    {
        $scanner = new ModuleDefinitionScanner();
        self::assertSame([], $scanner->scan($this->tempDir));
    }

    public function testScanDiscoversAndMergesContainerPhpDefinitions(): void
    {
        $moduleADir = $this->tempDir . '/ModuleA';
        $moduleBDir = $this->tempDir . '/ModuleB/Sub';
        mkdir($moduleADir, 0o777, true);
        mkdir($moduleBDir, 0o777, true);

        file_put_contents($moduleADir . '/container.php', '<?php return ["service.a" => "value_a", "shared" => "a"];');
        file_put_contents($moduleBDir . '/container.php', '<?php return ["service.b" => "value_b", "shared" => "b"];');

        $scanner = new ModuleDefinitionScanner();
        $definitions = $scanner->scan($this->tempDir);

        self::assertArrayHasKey('service.a', $definitions);
        self::assertArrayHasKey('service.b', $definitions);
        self::assertSame('value_a', $definitions['service.a']);
        self::assertSame('value_b', $definitions['service.b']);
    }

    public function testScanThrowsExceptionOnNonArrayContainerReturns(): void
    {
        $moduleDir = $this->tempDir . '/InvalidModule';
        mkdir($moduleDir, 0o777, true);
        file_put_contents($moduleDir . '/container.php', '<?php return "not an array";');

        $scanner = new ModuleDefinitionScanner();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains('must return an array of service definitions');
        $scanner->scan($this->tempDir);
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $scanned = scandir($dir);
        $files = array_diff($scanned !== false ? $scanned : [], ['.', '..']);
        foreach ($files as $file) {
            $path = "$dir/$file";
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
