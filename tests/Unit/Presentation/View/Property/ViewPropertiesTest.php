<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\View\Property;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\View\Property\ViewProperties;
use PHPUnit\Framework\TestCase;

final class ViewPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new ViewProperties();

        self::assertSame('smarty', $props->getDefaultEngine());
        self::assertSame('404', $props->getErrorTemplate(HttpStatus::NOT_FOUND));
        self::assertSame('500', $props->getErrorTemplate(HttpStatus::INTERNAL_SERVER_ERROR));
    }

    public function testCustomDefaultEngine(): void
    {
        $props = new ViewProperties(defaultEngine: 'twig');

        self::assertSame('twig', $props->getDefaultEngine());
    }

    public function testGetErrorTemplateMatchesExactCode(): void
    {
        $props = new ViewProperties([
            404 => 'errors/404',
            500 => 'errors/500',
            'default' => 'errors/generic',
        ]);

        self::assertSame('errors/404', $props->getErrorTemplate(HttpStatus::NOT_FOUND));
        self::assertSame('errors/500', $props->getErrorTemplate(HttpStatus::INTERNAL_SERVER_ERROR));
        self::assertSame('errors/generic', $props->getErrorTemplate(HttpStatus::FORBIDDEN));
    }

    public function testGetErrorTemplateFallsBackToStatusCodeStringWhenNoDefault(): void
    {
        $props = new ViewProperties([]);

        self::assertSame('404', $props->getErrorTemplate(HttpStatus::NOT_FOUND));
        self::assertSame('500', $props->getErrorTemplate(HttpStatus::INTERNAL_SERVER_ERROR));
    }
}
