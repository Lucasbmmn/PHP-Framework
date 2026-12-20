<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\View\Property;

use Lucasbmmn\Framework\Presentation\View\Property\SmartyProperties;
use PHPUnit\Framework\TestCase;

final class SmartyPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new SmartyProperties();

        self::assertSame('templates', $props->getTemplateDir());
        self::assertSame('var/cache/smarty', $props->getCompileDir());
        self::assertSame('.tpl', $props->getDefaultExtension());
    }

    public function testCustomValues(): void
    {
        $props = new SmartyProperties(
            templateDir: '/templates',
            compileDir: '/templates_c',
            defaultExtension: '.tpl',
        );

        self::assertSame('/templates', $props->getTemplateDir());
        self::assertSame('/templates_c', $props->getCompileDir());
        self::assertSame('.tpl', $props->getDefaultExtension());
    }
}
