<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Exception;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\Exception\BadRequestException;
use Lucasbmmn\Framework\Presentation\Exception\HttpException;
use Lucasbmmn\Framework\Presentation\Exception\MethodNotAllowedException;
use Lucasbmmn\Framework\Presentation\Exception\NotFoundException;
use Lucasbmmn\Framework\Presentation\Exception\UnauthorizedException;
use Lucasbmmn\Framework\Presentation\Exception\UnprocessableContentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HttpExceptionTest extends TestCase
{
    /**
     * @param class-string<HttpException> $exceptionClass
     */
    #[DataProvider('exceptionClassesProvider')]
    public function testExceptionDefaultProperties(
        string $exceptionClass,
        HttpStatus $expectedStatus,
        string $expectedError,
        string $expectedDefaultMessage,
        ?string $expectedDefaultCode,
    ): void {
        /** @var HttpException $exception */
        $exception = new $exceptionClass();

        self::assertSame($expectedStatus, $exception->getStatus());
        self::assertSame($expectedError, $exception->getError());
        self::assertSame($expectedDefaultMessage, $exception->getMessage());
        self::assertSame($expectedDefaultCode, $exception->getErrorCode());
    }

    public static function exceptionClassesProvider(): iterable
    {
        return [
            'BadRequestException' => [
                BadRequestException::class,
                HttpStatus::BAD_REQUEST,
                'Bad Request',
                'Bad Request',
                null,
            ],
            'MethodNotAllowedException' => [
                MethodNotAllowedException::class,
                HttpStatus::METHOD_NOT_ALLOWED,
                'Method Not Allowed',
                'Method Not Allowed',
                null,
            ],
            'NotFoundException' => [
                NotFoundException::class,
                HttpStatus::NOT_FOUND,
                'Not Found',
                'Not Found',
                null,
            ],
            'UnauthorizedException' => [
                UnauthorizedException::class,
                HttpStatus::UNAUTHORIZED,
                'Unauthorized',
                'Unauthorized',
                null,
            ],
            'UnprocessableContentException' => [
                UnprocessableContentException::class,
                HttpStatus::UNPROCESSABLE_ENTITY,
                'Unprocessable Content',
                'Unprocessable Content',
                null,
            ],
        ];
    }

    public function testCustomMessageAndErrorCodeAndChainedPrevious(): void
    {
        $previous = new RuntimeException('Underlying connection dropped.');

        $exception = new BadRequestException(
            message: 'Invalid payload format.',
            errorCode: 'INVALID_JSON_BODY',
            code: 1042,
            previous: $previous,
        );

        self::assertSame(HttpStatus::BAD_REQUEST, $exception->getStatus());
        self::assertSame('Bad Request', $exception->getError());
        self::assertSame('Invalid payload format.', $exception->getMessage());
        self::assertSame('INVALID_JSON_BODY', $exception->getErrorCode());
        self::assertSame(1042, $exception->getCode());
        self::assertSame($previous, $exception->getPrevious());
    }

    public function testAbstractHttpExceptionCustomProperties(): void
    {
        $anonymousException = new class(message: 'Custom message', status: HttpStatus::IM_A_TEAPOT, errorCode: 'TEAPOT_ERROR') extends HttpException {};

        self::assertSame(HttpStatus::IM_A_TEAPOT, $anonymousException->getStatus());
        self::assertSame("I'm a teapot", $anonymousException->getError());
        self::assertSame('Custom message', $anonymousException->getMessage());
        self::assertSame('TEAPOT_ERROR', $anonymousException->getErrorCode());
    }
}
