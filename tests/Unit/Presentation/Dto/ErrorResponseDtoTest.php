<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Dto;

use DateTimeImmutable;
use DateTimeInterface;
use Lucasbmmn\Framework\Presentation\Dto\ErrorResponseDto;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ErrorResponseDtoTest extends TestCase
{
    public function testGetters(): void
    {
        $timestamp = new DateTimeImmutable('2026-08-23T21:34:18Z');
        $response = new ErrorResponseDto(
            status: HttpStatus::NOT_FOUND,
            message: 'User was not found.',
            code: 'USER_NOT_FOUND',
            violations: ['id' => ['Invalid ID']],
            requestId: 'req-12345',
            path: '/api/users/999',
            timestamp: $timestamp,
        );

        self::assertSame(HttpStatus::NOT_FOUND, $response->getStatus());
        self::assertSame('Not Found', $response->getError());
        self::assertSame('User was not found.', $response->getMessage());
        self::assertSame('USER_NOT_FOUND', $response->getCode());
        self::assertSame(['id' => ['Invalid ID']], $response->getViolations());
        self::assertSame('req-12345', $response->getRequestId());
        self::assertSame('/api/users/999', $response->getPath());
        self::assertSame($timestamp, $response->getTimestamp());
    }

    public function testPositionalConstructorArguments(): void
    {
        $response = new ErrorResponseDto(HttpStatus::NOT_FOUND, message: 'Item not found');

        self::assertSame(HttpStatus::NOT_FOUND, $response->getStatus());
        self::assertSame('Not Found', $response->getError());
        self::assertSame('Item not found', $response->getMessage());
    }

    public function testDefaultConstructorValues(): void
    {
        $response = new ErrorResponseDto();

        self::assertSame(HttpStatus::INTERNAL_SERVER_ERROR, $response->getStatus());
        self::assertSame('Internal Server Error', $response->getError());
        self::assertNull($response->getMessage());
        self::assertNull($response->getCode());
        self::assertNull($response->getViolations());
        self::assertNull($response->getRequestId());
        self::assertNull($response->getPath());
    }

    public function testDefaultStatusAndErrorWithCustomStatus(): void
    {
        $timestamp = new DateTimeImmutable('2026-08-23T21:34:18Z');
        $response = new ErrorResponseDto(status: HttpStatus::NOT_FOUND, timestamp: $timestamp);

        self::assertSame(HttpStatus::NOT_FOUND, $response->getStatus());
        self::assertSame('Not Found', $response->getError());
        self::assertSame($timestamp, $response->getTimestamp());
    }

    #[DataProvider('statusCodeProvider')]
    public function testResolveDefaultError(HttpStatus $status, string $expectedPhrase): void
    {
        self::assertSame($expectedPhrase, ErrorResponseDto::resolveDefaultError($status));
    }

    public static function statusCodeProvider(): iterable
    {
        return [
            [HttpStatus::BAD_REQUEST, 'Bad Request'],
            [HttpStatus::UNAUTHORIZED, 'Unauthorized'],
            [HttpStatus::FORBIDDEN, 'Forbidden'],
            [HttpStatus::NOT_FOUND, 'Not Found'],
            [HttpStatus::METHOD_NOT_ALLOWED, 'Method Not Allowed'],
            [HttpStatus::REQUEST_TIMEOUT, 'Request Timeout'],
            [HttpStatus::CONFLICT, 'Conflict'],
            [HttpStatus::GONE, 'Gone'],
            [HttpStatus::UNSUPPORTED_MEDIA_TYPE, 'Unsupported Media Type'],
            [HttpStatus::UNPROCESSABLE_ENTITY, 'Unprocessable Content'],
            [HttpStatus::TOO_MANY_REQUESTS, 'Too Many Requests'],
            [HttpStatus::INTERNAL_SERVER_ERROR, 'Internal Server Error'],
            [HttpStatus::BAD_GATEWAY, 'Bad Gateway'],
            [HttpStatus::SERVICE_UNAVAILABLE, 'Service Unavailable'],
            [HttpStatus::GATEWAY_TIMEOUT, 'Gateway Timeout'],
        ];
    }

    public function testWithers(): void
    {
        $fixedTimestamp = new DateTimeImmutable('2026-09-01T12:00:00Z');
        $newTimestamp = new DateTimeImmutable('2026-09-02T15:30:00Z');

        $base = new ErrorResponseDto();

        $modified = $base
            ->withStatus(HttpStatus::NOT_FOUND)
            ->withTimestamp($fixedTimestamp)
            ->withMessage('Resource missing')
            ->withCode('NOT_FOUND')
            ->withViolations(['field' => ['error 1']])
            ->withRequestId('req-123')
            ->withPath('/items/1');

        self::assertSame(HttpStatus::NOT_FOUND, $modified->getStatus());
        self::assertSame('Not Found', $modified->getError());
        self::assertSame($fixedTimestamp, $modified->getTimestamp());
        self::assertSame('Resource missing', $modified->getMessage());
        self::assertSame('NOT_FOUND', $modified->getCode());
        self::assertSame(['field' => ['error 1']], $modified->getViolations());
        self::assertSame('req-123', $modified->getRequestId());
        self::assertSame('/items/1', $modified->getPath());

        $withNewStatus = $modified->withStatus(HttpStatus::FORBIDDEN);
        self::assertSame(HttpStatus::FORBIDDEN, $withNewStatus->getStatus());
        self::assertSame('Forbidden', $withNewStatus->getError());

        $withNewTime = $modified->withTimestamp($newTimestamp);
        self::assertSame($newTimestamp, $withNewTime->getTimestamp());
    }

    public function testAddViolation(): void
    {
        $dto = new ErrorResponseDto(status: HttpStatus::UNPROCESSABLE_ENTITY)
            ->withMessage('Validation error')
            ->addViolation('email', 'Email is invalid')
            ->addViolation('email', 'Email domain not allowed')
            ->addViolation('password', 'Password too short');

        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY, $dto->getStatus());
        self::assertSame('Unprocessable Content', $dto->getError());
        self::assertSame([
            'email' => [
                'Email is invalid',
                'Email domain not allowed',
            ],
            'password' => [
                'Password too short',
            ],
        ], $dto->getViolations());
    }

    public function testImmutability(): void
    {
        $base = new ErrorResponseDto(status: HttpStatus::BAD_REQUEST);
        $branchA = $base->withMessage('Error A');
        $branchB = $base->withMessage('Error B');

        self::assertNotSame($base, $branchA);
        self::assertNotSame($base, $branchB);
        self::assertNotSame($branchA, $branchB);
        self::assertNull($base->getMessage());
        self::assertSame('Error A', $branchA->getMessage());
        self::assertSame('Error B', $branchB->getMessage());
    }

    /**
     * @param array<string, mixed>|null $violations
     * @param array<string, mixed>      $expectedJson
     */
    #[DataProvider('jsonSerializationProvider')]
    public function testJsonSerialization(
        DateTimeImmutable $timestamp,
        ?string $message,
        ?string $code,
        ?array $violations,
        HttpStatus $status,
        ?string $requestId,
        ?string $path,
        array $expectedJson,
    ): void {
        $response = new ErrorResponseDto(
            status: $status,
            message: $message,
            code: $code,
            violations: $violations,
            requestId: $requestId,
            path: $path,
            timestamp: $timestamp,
        );

        self::assertSame($expectedJson, $response->jsonSerialize());
    }

    public static function jsonSerializationProvider(): iterable
    {
        $fixedTime = new DateTimeImmutable('2026-08-23T21:34:18+00:00');

        return [
            'minimal error only with default status 500' => [
                'timestamp' => $fixedTime,
                'message' => null,
                'code' => null,
                'violations' => null,
                'status' => HttpStatus::INTERNAL_SERVER_ERROR,
                'requestId' => null,
                'path' => null,
                'expectedJson' => [
                    'status' => 500,
                    'error' => 'Internal Server Error',
                    'timestamp' => $fixedTime->format(DateTimeInterface::ATOM),
                ],
            ],
            'empty string message omitted' => [
                'timestamp' => $fixedTime,
                'message' => '',
                'code' => null,
                'violations' => null,
                'status' => HttpStatus::BAD_REQUEST,
                'requestId' => null,
                'path' => null,
                'expectedJson' => [
                    'status' => 400,
                    'error' => 'Bad Request',
                    'timestamp' => $fixedTime->format(DateTimeInterface::ATOM),
                ],
            ],
            'with message and code' => [
                'timestamp' => $fixedTime,
                'message' => 'Missing token.',
                'code' => 'AUTH_REQUIRED',
                'violations' => null,
                'status' => HttpStatus::UNAUTHORIZED,
                'requestId' => null,
                'path' => null,
                'expectedJson' => [
                    'status' => 401,
                    'error' => 'Unauthorized',
                    'timestamp' => $fixedTime->format(DateTimeInterface::ATOM),
                    'code' => 'AUTH_REQUIRED',
                    'message' => 'Missing token.',
                ],
            ],
            'with violations list' => [
                'timestamp' => $fixedTime,
                'message' => 'Validation failed.',
                'code' => 'VALIDATION_FAILED',
                'violations' => [
                    'email' => ['Invalid email address.'],
                ],
                'status' => HttpStatus::UNPROCESSABLE_ENTITY,
                'requestId' => null,
                'path' => null,
                'expectedJson' => [
                    'status' => 422,
                    'error' => 'Unprocessable Content',
                    'timestamp' => $fixedTime->format(DateTimeInterface::ATOM),
                    'code' => 'VALIDATION_FAILED',
                    'message' => 'Validation failed.',
                    'violations' => [
                        'email' => ['Invalid email address.'],
                    ],
                ],
            ],
            'full error with requestId, timestamp, and path' => [
                'timestamp' => $fixedTime,
                'message' => 'User not found.',
                'code' => 'USER_NOT_FOUND',
                'violations' => null,
                'status' => HttpStatus::NOT_FOUND,
                'requestId' => 'req-abc-123',
                'path' => '/api/users/42',
                'expectedJson' => [
                    'status' => 404,
                    'error' => 'Not Found',
                    'timestamp' => $fixedTime->format(DateTimeInterface::ATOM),
                    'code' => 'USER_NOT_FOUND',
                    'message' => 'User not found.',
                    'path' => '/api/users/42',
                    'request_id' => 'req-abc-123',
                ],
            ],
        ];
    }
}
