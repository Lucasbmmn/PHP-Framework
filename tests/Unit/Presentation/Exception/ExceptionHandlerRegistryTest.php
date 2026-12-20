<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Exception;

use DomainException;
use Exception;
use LogicException;
use Lucasbmmn\Framework\Exception\AccessDeniedExceptionInterface;
use Lucasbmmn\Framework\Exception\BadGatewayExceptionInterface;
use Lucasbmmn\Framework\Exception\ConflictExceptionInterface;
use Lucasbmmn\Framework\Exception\InvalidOperationExceptionInterface;
use Lucasbmmn\Framework\Exception\NotFoundExceptionInterface;
use Lucasbmmn\Framework\Exception\QuotaExceededExceptionInterface;
use Lucasbmmn\Framework\Exception\RuntimeException;
use Lucasbmmn\Framework\Exception\UnauthorizedExceptionInterface;
use Lucasbmmn\Framework\Infrastructure\Http\Exception\HttpClientException;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionHandlerRegistry;
use Lucasbmmn\Framework\Presentation\Exception\ExceptionMapping;
use Lucasbmmn\Framework\Validation\Exception\ValidationException;
use Lucasbmmn\Framework\Validation\Exception\ValidationExceptionInterface;
use Override;
use PHPUnit\Framework\TestCase;
use Throwable;

final class ExceptionHandlerRegistryTest extends TestCase
{
    private ExceptionHandlerRegistry $registry;

    #[Override]
    protected function setUp(): void
    {
        $this->registry = new ExceptionHandlerRegistry();
    }

    public function testResolvesValidationExceptionInterfaceByDefault(): void
    {
        $violations = ['email' => ['Invalid email address.']];
        $exception = new ValidationException($violations, 'Validation error', 'CUSTOM_VALIDATION_ERR');

        $mapping = $this->registry->resolve($exception);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY, $mapping->getStatus());
        self::assertSame('CUSTOM_VALIDATION_ERR', $mapping->getErrorCode());
        self::assertSame($violations, $mapping->getViolations());
    }

    public function testResolvesDefaultValidationExceptionWithoutCustomCode(): void
    {
        $violations = ['email' => ['Invalid email address.']];
        $exception = new ValidationException($violations);

        $mapping = $this->registry->resolve($exception);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY, $mapping->getStatus());
        self::assertSame('VALIDATION_FAILED', $mapping->getErrorCode());
        self::assertSame($violations, $mapping->getViolations());
    }

    public function testResolvesCustomValidationExceptionInterfaceImplementation(): void
    {
        $customException = new class extends Exception implements ValidationExceptionInterface {
            public function __construct()
            {
                parent::__construct('Custom invalid');
            }

            #[Override]
            public function getViolations(): array
            {
                return ['field' => ['Field required']];
            }

            #[Override]
            public function getErrorCode(): ?string
            {
                return null;
            }
        };

        $mapping = $this->registry->resolve($customException);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY, $mapping->getStatus());
        self::assertSame('VALIDATION_FAILED', $mapping->getErrorCode());
        self::assertSame(['field' => ['Field required']], $mapping->getViolations());
    }

    public function testResolvesNotFoundExceptionInterfaceByDefault(): void
    {
        $customNotFound = new class extends RuntimeException implements NotFoundExceptionInterface {};

        $mapping = $this->registry->resolve($customNotFound);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::NOT_FOUND, $mapping->getStatus());
        self::assertSame('RESOURCE_NOT_FOUND', $mapping->getErrorCode());
        self::assertNull($mapping->getViolations());
    }

    public function testResolvesConflictExceptionInterfaceByDefault(): void
    {
        $customConflict = new class extends RuntimeException implements ConflictExceptionInterface {};

        $mapping = $this->registry->resolve($customConflict);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::CONFLICT, $mapping->getStatus());
        self::assertSame('RESOURCE_CONFLICT', $mapping->getErrorCode());
        self::assertNull($mapping->getViolations());
    }

    public function testResolvesAccessDeniedExceptionInterfaceByDefault(): void
    {
        $customForbidden = new class extends RuntimeException implements AccessDeniedExceptionInterface {};

        $mapping = $this->registry->resolve($customForbidden);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::FORBIDDEN, $mapping->getStatus());
        self::assertSame('ACCESS_DENIED', $mapping->getErrorCode());
        self::assertNull($mapping->getViolations());
    }

    public function testResolvesUnauthorizedExceptionInterfaceByDefault(): void
    {
        $customUnauthorized = new class extends RuntimeException implements UnauthorizedExceptionInterface {};

        $mapping = $this->registry->resolve($customUnauthorized);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::UNAUTHORIZED, $mapping->getStatus());
        self::assertSame('UNAUTHORIZED', $mapping->getErrorCode());
        self::assertNull($mapping->getViolations());
    }

    public function testResolvesBadGatewayExceptionInterfaceByDefault(): void
    {
        $customGateway = new class extends RuntimeException implements BadGatewayExceptionInterface {};

        $mapping = $this->registry->resolve($customGateway);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::BAD_GATEWAY, $mapping->getStatus());
        self::assertSame('UPSTREAM_HTTP_ERROR', $mapping->getErrorCode());
        self::assertNull($mapping->getViolations());
    }

    public function testResolvesHttpClientExceptionByDefault(): void
    {
        $exception = new HttpClientException('Timeout', 'GET', 'https://api.example.com');

        $mapping = $this->registry->resolve($exception);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::BAD_GATEWAY, $mapping->getStatus());
        self::assertSame('UPSTREAM_HTTP_ERROR', $mapping->getErrorCode());
    }

    public function testCustomMapping(): void
    {
        $this->registry->map(
            DomainException::class,
            HttpStatus::CONFLICT,
            'DOMAIN_CONFLICT',
        );

        $exception = new DomainException('Duplicate key');
        $mapping = $this->registry->resolve($exception);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::CONFLICT, $mapping->getStatus());
        self::assertSame('DOMAIN_CONFLICT', $mapping->getErrorCode());
    }

    public function testCustomMappingWithExceptionMappingInstance(): void
    {
        $customMapping = new ExceptionMapping(
            status: HttpStatus::FORBIDDEN,
            errorCode: 'DOMAIN_LOCKED',
        );

        $this->registry->map(DomainException::class, $customMapping);

        $exception = new DomainException('Account locked');
        $resolved = $this->registry->resolve($exception);

        self::assertNotNull($resolved);
        self::assertSame(HttpStatus::FORBIDDEN, $resolved->getStatus());
        self::assertSame('DOMAIN_LOCKED', $resolved->getErrorCode());
    }

    public function testGetMappingsReturnsConfiguredExceptionMappingObjects(): void
    {
        $mappings = $this->registry->getMappings();

        self::assertArrayHasKey(ValidationExceptionInterface::class, $mappings);
        self::assertSame(HttpStatus::UNPROCESSABLE_ENTITY, $mappings[ValidationExceptionInterface::class]->getStatus());
        self::assertSame('VALIDATION_FAILED', $mappings[ValidationExceptionInterface::class]->getErrorCode());

        self::assertArrayHasKey(NotFoundExceptionInterface::class, $mappings);
        self::assertSame(HttpStatus::NOT_FOUND, $mappings[NotFoundExceptionInterface::class]->getStatus());
    }

    public function testCustomMappingWithViolationsExtractor(): void
    {
        $customException = new class extends RuntimeException {
            /**
             * @return array<string, list<string>>
             */
            public function getErrors(): array
            {
                return ['key' => ['Custom error']];
            }
        };

        $this->registry->map(
            $customException::class,
            HttpStatus::BAD_REQUEST,
            'INVALID_PAYLOAD',
            static fn (Throwable $e): ?array => $e instanceof $customException ? $e->getErrors() : null,
        );

        $mapping = $this->registry->resolve($customException);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::BAD_REQUEST, $mapping->getStatus());
        self::assertSame('INVALID_PAYLOAD', $mapping->getErrorCode());
        self::assertSame(['key' => ['Custom error']], $mapping->getViolations());
    }

    public function testCustomHandler(): void
    {
        $this->registry->registerHandler(
            DomainException::class,
            static fn (Throwable $e) => new ExceptionMapping(
                HttpStatus::FORBIDDEN,
                'DOMAIN_FORBIDDEN',
            ),
        );

        $exception = new DomainException('Access restricted');
        $mapping = $this->registry->resolve($exception);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::FORBIDDEN, $mapping->getStatus());
        self::assertSame('DOMAIN_FORBIDDEN', $mapping->getErrorCode());
    }

    public function testExactClassMatchTakesPrecedenceOverInterface(): void
    {
        $this->registry->map(
            ValidationException::class,
            HttpStatus::CONFLICT,
            'SPECIFIC_CONFLICT',
        );

        $exception = new ValidationException(['key' => ['error']]);
        $mapping = $this->registry->resolve($exception);

        self::assertNotNull($mapping);
        // Exact match on ValidationException took precedence over interface ValidationExceptionInterface
        self::assertSame(HttpStatus::CONFLICT, $mapping->getStatus());
        self::assertSame('SPECIFIC_CONFLICT', $mapping->getErrorCode());
    }

    public function testResolvesNewMarkerInterfaces(): void
    {
        $invalidOperation = new class extends Exception implements InvalidOperationExceptionInterface {};
        $quotaExceeded = new class extends Exception implements QuotaExceededExceptionInterface {};

        $mappingInvalidOp = $this->registry->resolve($invalidOperation);
        self::assertNotNull($mappingInvalidOp);
        self::assertSame(HttpStatus::BAD_REQUEST, $mappingInvalidOp->getStatus());
        self::assertSame('INVALID_OPERATION', $mappingInvalidOp->getErrorCode());

        $mappingQuota = $this->registry->resolve($quotaExceeded);
        self::assertNotNull($mappingQuota);
        self::assertSame(HttpStatus::TOO_MANY_REQUESTS, $mappingQuota->getStatus());
        self::assertSame('QUOTA_EXCEEDED', $mappingQuota->getErrorCode());
    }

    public function testUnregisteredExceptionReturnsNull(): void
    {
        $unhandled = new Exception('Unexpected failure');
        self::assertNull($this->registry->resolve($unhandled));
    }

    public function testCustomHandlerResolvesViaInheritance(): void
    {
        $this->registry->registerHandler(
            LogicException::class,
            static fn (Throwable $e) => new ExceptionMapping(HttpStatus::BAD_REQUEST, 'INHERITED_LOGIC_ERROR'),
        );

        $childException = new DomainException('Domain error is a LogicException');
        $mapping = $this->registry->resolve($childException);

        self::assertNotNull($mapping);
        self::assertSame(HttpStatus::BAD_REQUEST, $mapping->getStatus());
        self::assertSame('INHERITED_LOGIC_ERROR', $mapping->getErrorCode());
    }

    public function testExceptionMappingViolationsExtractorGetter(): void
    {
        $extractor = static fn (Throwable $e) => ['field' => ['error']];
        $mapping = new ExceptionMapping(
            status: HttpStatus::BAD_REQUEST,
            errorCode: 'TEST',
            violationsExtractor: $extractor,
        );

        self::assertSame($extractor, $mapping->getViolationsExtractor());
    }
}
