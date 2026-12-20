<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Config\Enum;

use InvalidArgumentException;
use Lucasbmmn\Framework\Infrastructure\Config\Enum\EnvironmentEnum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EnvironmentEnumTest extends TestCase
{
    #[DataProvider('environmentPredicateProvider')]
    public function testEnvironmentPredicates(
        EnvironmentEnum $env,
        bool $isDevelopment,
        bool $isStaging,
        bool $isTesting,
        bool $isProduction,
    ): void {
        self::assertSame($isDevelopment, $env->isDevelopment());
        self::assertSame($isStaging, $env->isStaging());
        self::assertSame($isTesting, $env->isTesting());
        self::assertSame($isProduction, $env->isProduction());
    }

    /**
     * @return array<string, array{0: EnvironmentEnum, 1: bool, 2: bool, 3: bool, 4: bool}>
     */
    public static function environmentPredicateProvider(): iterable
    {
        return [
            'development' => [EnvironmentEnum::DEVELOPMENT, true, false, false, false],
            'staging' => [EnvironmentEnum::STAGING, false, true, false, false],
            'testing' => [EnvironmentEnum::TESTING, false, false, true, false],
            'production' => [EnvironmentEnum::PRODUCTION, false, false, false, true],
        ];
    }

    #[DataProvider('fromStringProvider')]
    public function testFromString(?string $input, EnvironmentEnum $expected): void
    {
        self::assertSame($expected, EnvironmentEnum::fromString($input));
    }

    /**
     * @return array<string, array{0: string|null, 1: EnvironmentEnum}>
     */
    public static function fromStringProvider(): iterable
    {
        return [
            'exact lowercase development' => ['development', EnvironmentEnum::DEVELOPMENT],
            'short alias dev' => ['dev', EnvironmentEnum::DEVELOPMENT],
            'uppercase DEV' => ['DEV', EnvironmentEnum::DEVELOPMENT],
            'uppercase DEVELOPMENT' => ['DEVELOPMENT', EnvironmentEnum::DEVELOPMENT],
            'short alias stage' => ['stage', EnvironmentEnum::STAGING],
            'lowercase staging' => ['staging', EnvironmentEnum::STAGING],
            'uppercase STAGING' => ['STAGING', EnvironmentEnum::STAGING],
            'short alias test' => ['test', EnvironmentEnum::TESTING],
            'lowercase testing' => ['testing', EnvironmentEnum::TESTING],
            'uppercase TESTING' => ['TESTING', EnvironmentEnum::TESTING],
            'short alias prod' => ['prod', EnvironmentEnum::PRODUCTION],
            'mixed case Production' => ['Production', EnvironmentEnum::PRODUCTION],
            'lowercase production' => ['production', EnvironmentEnum::PRODUCTION],
            'uppercase PROD' => ['PROD', EnvironmentEnum::PRODUCTION],
            'trimmed input' => ['  prod  ', EnvironmentEnum::PRODUCTION],
        ];
    }

    #[DataProvider('invalidEnvironmentProvider')]
    public function testFromStringThrowsExceptionOnInvalidValue(?string $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs("Unknown environment '$input'. Supported values: development (dev), staging (stage), testing (test), production (prod).");

        EnvironmentEnum::fromString($input);
    }

    /**
     * @return array<string, array{0: string|null}>
     */
    public static function invalidEnvironmentProvider(): iterable
    {
        return [
            'null' => [null],
            'empty string' => [''],
            'whitespace only' => ['   '],
            'unknown env' => ['invalid_env'],
            'unsupported stage' => ['local'],
        ];
    }
}
