<?php

declare(strict_types=1);

namespace Tests\Unit\Property\Exception;

use Lucasbmmn\Framework\Property\Exception\PropertyBindingException;
use PHPUnit\Framework\TestCase;

final class PropertyBindingExceptionTest extends TestCase
{
    public function testExtendsRuntimeException(): void
    {
        $exception = new PropertyBindingException('Missing required config parameter.');

        self::assertSame('Missing required config parameter.', $exception->getMessage());
    }
}
