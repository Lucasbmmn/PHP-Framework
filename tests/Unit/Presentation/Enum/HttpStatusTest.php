<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Enum;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use PHPUnit\Framework\TestCase;

final class HttpStatusTest extends TestCase
{
    public function testPhrases(): void
    {
        self::assertSame('OK', HttpStatus::OK->phrase());
        self::assertSame('Created', HttpStatus::CREATED->phrase());
        self::assertSame('No Content', HttpStatus::NO_CONTENT->phrase());
        self::assertSame('Bad Request', HttpStatus::BAD_REQUEST->phrase());
        self::assertSame('Unauthorized', HttpStatus::UNAUTHORIZED->phrase());
        self::assertSame('Forbidden', HttpStatus::FORBIDDEN->phrase());
        self::assertSame('Not Found', HttpStatus::NOT_FOUND->phrase());
        self::assertSame('Method Not Allowed', HttpStatus::METHOD_NOT_ALLOWED->phrase());
        self::assertSame('Conflict', HttpStatus::CONFLICT->phrase());
        self::assertSame('Unprocessable Content', HttpStatus::UNPROCESSABLE_ENTITY->phrase());
        self::assertSame('Too Many Requests', HttpStatus::TOO_MANY_REQUESTS->phrase());
        self::assertSame('Internal Server Error', HttpStatus::INTERNAL_SERVER_ERROR->phrase());
        self::assertSame('Bad Gateway', HttpStatus::BAD_GATEWAY->phrase());
        self::assertSame('Service Unavailable', HttpStatus::SERVICE_UNAVAILABLE->phrase());
        self::assertSame('Gateway Timeout', HttpStatus::GATEWAY_TIMEOUT->phrase());
    }

    public function testClassificationHelpers(): void
    {
        self::assertTrue(HttpStatus::CONTINUE->isInformational());
        self::assertFalse(HttpStatus::OK->isInformational());

        self::assertTrue(HttpStatus::OK->isSuccessful());
        self::assertTrue(HttpStatus::CREATED->isSuccessful());
        self::assertTrue(HttpStatus::NO_CONTENT->isSuccessful());
        self::assertFalse(HttpStatus::NOT_FOUND->isSuccessful());

        self::assertTrue(HttpStatus::MOVED_PERMANENTLY->isRedirection());
        self::assertFalse(HttpStatus::OK->isRedirection());

        self::assertTrue(HttpStatus::BAD_REQUEST->isClientError());
        self::assertTrue(HttpStatus::NOT_FOUND->isClientError());
        self::assertTrue(HttpStatus::UNPROCESSABLE_ENTITY->isClientError());
        self::assertFalse(HttpStatus::INTERNAL_SERVER_ERROR->isClientError());

        self::assertTrue(HttpStatus::INTERNAL_SERVER_ERROR->isServerError());
        self::assertTrue(HttpStatus::BAD_GATEWAY->isServerError());
        self::assertFalse(HttpStatus::BAD_REQUEST->isServerError());

        self::assertTrue(HttpStatus::NOT_FOUND->isError());
        self::assertTrue(HttpStatus::INTERNAL_SERVER_ERROR->isError());
        self::assertFalse(HttpStatus::OK->isError());
    }

    public function testAllCasesHavePhrases(): void
    {
        foreach (HttpStatus::cases() as $case) {
            self::assertNotSame('', $case->phrase());
            self::assertGreaterThan(0, $case->value);
        }
    }
}
