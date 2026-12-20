<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Property;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Property\ConfigPathResolver;
use Lucasbmmn\Framework\Property\PropertyHydrator;
use Lucasbmmn\Framework\Property\PropertyValueCaster;
use Lucasbmmn\Framework\Security\Property\HttpsProperties;
use PHPUnit\Framework\TestCase;

final class HttpsPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new HttpsProperties();

        self::assertFalse($props->isForceHttps());
        self::assertSame(HttpStatus::PERMANENT_REDIRECT, $props->getStatusCode());
        self::assertTrue($props->isCheckProxyHeaders());
        self::assertFalse($props->isHsts());
        self::assertSame(31536000, $props->getHstsMaxAge());
        self::assertTrue($props->isHstsIncludeSubDomains());
        self::assertFalse($props->isHstsPreload());
    }

    public function testCustomValues(): void
    {
        $props = new HttpsProperties(
            forceHttps: true,
            statusCode: HttpStatus::MOVED_PERMANENTLY,
            checkProxyHeaders: false,
            hsts: true,
            hstsMaxAge: 86400,
            hstsIncludeSubDomains: false,
            hstsPreload: true,
        );

        self::assertTrue($props->isForceHttps());
        self::assertSame(HttpStatus::MOVED_PERMANENTLY, $props->getStatusCode());
        self::assertFalse($props->isCheckProxyHeaders());
        self::assertTrue($props->isHsts());
        self::assertSame(86400, $props->getHstsMaxAge());
        self::assertFalse($props->isHstsIncludeSubDomains());
        self::assertTrue($props->isHstsPreload());
    }

    public function testHydrationFromConfigArray(): void
    {
        $hydrator = new PropertyHydrator(
            new ConfigPathResolver(),
            new PropertyValueCaster(),
        );

        $config = [
            'security' => [
                'https' => [
                    'force_https' => true,
                    'status_code' => 301,
                    'check_proxy_headers' => false,
                    'hsts' => true,
                    'hsts_max_age' => 7200,
                    'hsts_include_sub_domains' => false,
                    'hsts_preload' => true,
                ],
            ],
        ];

        /** @var HttpsProperties $props */
        $props = $hydrator->hydrate(HttpsProperties::class, $config);

        self::assertTrue($props->isForceHttps());
        self::assertSame(HttpStatus::MOVED_PERMANENTLY, $props->getStatusCode());
        self::assertFalse($props->isCheckProxyHeaders());
        self::assertTrue($props->isHsts());
        self::assertSame(7200, $props->getHstsMaxAge());
        self::assertFalse($props->isHstsIncludeSubDomains());
        self::assertTrue($props->isHstsPreload());
    }
}
