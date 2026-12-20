<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Config;

use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Infrastructure\Config\ConfigFactory;
use Lucasbmmn\Framework\Infrastructure\Config\Env;
use PHPUnit\Framework\TestCase;

final class ConfigFactoryTest extends TestCase
{
    public function testCreateReturnsEmptyArrayWhenNoConfigFileExists(): void
    {
        $factory = new ConfigFactory('/non/existent/dir');
        $config = $factory->create();

        self::assertSame([], $config);
    }

    public function testCreateWithCallableConfigFile(): void
    {
        $tempConfigFile = sys_get_temp_dir() . '/test_config_' . uniqid() . '.php';
        file_put_contents(
            $tempConfigFile,
            '<?php return fn(Lucasbmmn\Framework\Infrastructure\Config\EnvInterface $env): array => [
                "app" => [
                    "env" => $env->getString("APP_ENV", "production"),
                    "debug" => $env->getBool("APP_DEBUG", false),
                ],
                "database" => [
                    "port" => $env->getInt("DATABASE_PORT", 3306),
                ],
            ];',
        );

        $baseDir = sys_get_temp_dir();
        $env = new Env($baseDir, [
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'true',
            'DATABASE_PORT' => '3307',
        ]);

        $factory = new ConfigFactory($baseDir, $env, $tempConfigFile);
        $config = $factory->create();

        self::assertIsArray($config['app']);
        self::assertSame('testing', $config['app']['env']);
        self::assertTrue($config['app']['debug']);
        self::assertIsArray($config['database']);
        self::assertSame(3307, $config['database']['port']);

        unlink($tempConfigFile);
    }

    public function testCreateWithStaticArrayConfigFile(): void
    {
        $tempConfigFile = sys_get_temp_dir() . '/test_static_config_' . uniqid() . '.php';
        file_put_contents($tempConfigFile, '<?php return ["static_setting" => "static_value"];');

        $baseDir = sys_get_temp_dir();
        $env = new Env($baseDir, []);

        $factory = new ConfigFactory($baseDir, $env, $tempConfigFile);
        $config = $factory->create();

        self::assertSame('static_value', $config['static_setting']);

        unlink($tempConfigFile);
    }

    public function testCreateWithCustomCacheDirLoadsEnvCacheFile(): void
    {
        $tempDir = sys_get_temp_dir() . '/cf_cache_test_' . uniqid();
        mkdir($tempDir, 0o777, true);

        $envCacheFile = $tempDir . '/env.php';
        file_put_contents($envCacheFile, '<?php return ["CUSTOM_LOADED_KEY" => "cached_value_123"];');

        $tempConfigFile = $tempDir . '/config.php';
        file_put_contents(
            $tempConfigFile,
            '<?php return fn(Lucasbmmn\Framework\Infrastructure\Config\EnvInterface $env): array => [
                "custom_key" => $env->getString("CUSTOM_LOADED_KEY", "default"),
            ];',
        );

        $factory = new ConfigFactory(
            baseDir: $tempDir,
            configFile: $tempConfigFile,
            cacheDir: $tempDir,
        );

        $config = $factory->create();
        self::assertSame('cached_value_123', $config['custom_key']);

        unlink($envCacheFile);
        unlink($tempConfigFile);
        rmdir($tempDir);
    }

    public function testCreateLoadsDotEnvWhenNoEnvCacheExists(): void
    {
        $tempDir = sys_get_temp_dir() . '/cf_dotenv_test_' . uniqid();
        mkdir($tempDir, 0o777, true);

        $dotEnvFile = $tempDir . '/.env';
        file_put_contents($dotEnvFile, "DOTENV_TEST_VAR=from_dotenv_file\n");

        $tempConfigFile = $tempDir . '/config.php';
        file_put_contents(
            $tempConfigFile,
            '<?php return fn(Lucasbmmn\Framework\Infrastructure\Config\EnvInterface $env): array => [
                "dotenv_val" => $env->getString("DOTENV_TEST_VAR", "default"),
            ];',
        );

        $factory = new ConfigFactory(
            baseDir: $tempDir,
            configFile: $tempConfigFile,
            cacheDir: $tempDir . '/non_existent_cache',
        );

        $config = $factory->create();
        self::assertSame('from_dotenv_file', $config['dotenv_val']);

        unlink($dotEnvFile);
        unlink($tempConfigFile);
        rmdir($tempDir);
    }

    public function testCreateThrowsLogicExceptionWhenConfigFileReturnsNonArray(): void
    {
        $tempConfigFile = sys_get_temp_dir() . '/test_invalid_config_' . uniqid() . '.php';
        file_put_contents($tempConfigFile, '<?php return "invalid_string_return";');

        $baseDir = sys_get_temp_dir();
        $factory = new ConfigFactory($baseDir, new Env($baseDir, []), $tempConfigFile);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs("Configuration file \"$tempConfigFile\" must return an array or a callable returning an array, string returned.");

        try {
            $factory->create();
        } finally {
            unlink($tempConfigFile);
        }
    }

    public function testCreateThrowsLogicExceptionWhenCallableReturnsNonArray(): void
    {
        $tempConfigFile = sys_get_temp_dir() . '/test_invalid_callable_config_' . uniqid() . '.php';
        file_put_contents($tempConfigFile, '<?php return fn() => null;');

        $baseDir = sys_get_temp_dir();
        $factory = new ConfigFactory($baseDir, new Env($baseDir, []), $tempConfigFile);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs("Configuration file \"$tempConfigFile\" must return an array or a callable returning an array, null returned.");

        try {
            $factory->create();
        } finally {
            unlink($tempConfigFile);
        }
    }
}
