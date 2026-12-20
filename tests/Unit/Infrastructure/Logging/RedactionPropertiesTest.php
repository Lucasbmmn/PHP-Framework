<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Logging;

use Lucasbmmn\Framework\Infrastructure\Logging\Property\RedactionProperties;
use PHPUnit\Framework\TestCase;

final class RedactionPropertiesTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $props = new RedactionProperties();

        self::assertNotSame([], $props->getHeaders());
        self::assertContains('authorization', $props->getHeaders());
        self::assertContains('x-api-key', $props->getHeaders());

        self::assertNotSame([], $props->getQueryParams());
        self::assertContains('token', $props->getQueryParams());
        self::assertContains('password', $props->getQueryParams());

        self::assertNotSame([], $props->getBodyKeys());
        self::assertContains('password', $props->getBodyKeys());
        self::assertContains('card_number', $props->getBodyKeys());

        self::assertNotSame([], $props->getRegexPatterns());
        self::assertArrayHasKey('bearer', $props->getRegexPatterns());
        self::assertArrayHasKey('credit_card', $props->getRegexPatterns());
    }

    public function testCustomValues(): void
    {
        $props = new RedactionProperties(
            headers: ['x-custom-token'],
            queryParams: ['session_token'],
            bodyKeys: ['private_data'],
            regexPatterns: ['custom' => '/[0-9]{10}/'],
        );

        self::assertSame(['x-custom-token'], $props->getHeaders());
        self::assertSame(['session_token'], $props->getQueryParams());
        self::assertSame(['private_data'], $props->getBodyKeys());
        self::assertSame(['custom' => '/[0-9]{10}/'], $props->getRegexPatterns());
    }
}
