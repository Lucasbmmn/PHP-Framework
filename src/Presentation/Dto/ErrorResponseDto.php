<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Dto;

use DateTimeImmutable;
use DateTimeInterface;
use JsonSerializable;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use NoDiscard;
use Override;

/**
 * DTO representing standard RFC 7807/9457-inspired API error response payloads.
 *
 * Provides immutable withers for fluid mutation and canonical HTTP error phrase resolution via HttpStatus.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc7807 RFC 7807: Problem Details for HTTP APIs.
 * @see https://datatracker.ietf.org/doc/html/rfc9457 RFC 9457: Problem Details for HTTP APIs.
 */
final readonly class ErrorResponseDto implements JsonSerializable
{
    /**
     * @param HttpStatus                $status     HTTP status enum (default {@see HttpStatus::INTERNAL_SERVER_ERROR}).
     * @param string|null               $message    Detailed error message.
     * @param string|null               $code       Machine-readable application error code.
     * @param array<string, mixed>|null $violations Field-level validation violations.
     * @param string|null               $requestId  Correlation request identifier.
     * @param string|null               $path       Request URI path where error occurred.
     * @param DateTimeImmutable         $timestamp  Timestamp of error occurrence (defaults to current time).
     */
    public function __construct(
        private HttpStatus $status = HttpStatus::INTERNAL_SERVER_ERROR,
        private ?string $message = null,
        private ?string $code = null,
        private ?array $violations = null,
        private ?string $requestId = null,
        private ?string $path = null,
        private DateTimeImmutable $timestamp = new DateTimeImmutable(),
    ) {}

    /**
     * Returns a new instance with the specified request correlation ID.
     *
     * @param string|null $requestId Unique request identifier.
     *
     * @return self Cloned DTO with updated requestId.
     */
    #[NoDiscard]
    public function withRequestId(?string $requestId): self
    {
        return clone ($this, ['requestId' => $requestId]);
    }

    /**
     * Returns a new instance with the specified occurrence timestamp.
     *
     * @param DateTimeImmutable $timestamp Occurrence timestamp.
     *
     * @return self Cloned DTO with updated timestamp.
     */
    #[NoDiscard]
    public function withTimestamp(DateTimeImmutable $timestamp): self
    {
        return clone ($this, ['timestamp' => $timestamp]);
    }

    /**
     * Returns a new instance with the specified HTTP status code.
     *
     * @param HttpStatus $status HTTP status enum.
     *
     * @return self Cloned DTO with updated status and error title.
     */
    #[NoDiscard]
    public function withStatus(HttpStatus $status): self
    {
        return clone ($this, ['status' => $status]);
    }

    /**
     * Returns a new instance with the specified machine-readable error code.
     *
     * @param string|null $code Machine-readable application error code.
     *
     * @return self Cloned DTO with updated code.
     */
    #[NoDiscard]
    public function withCode(?string $code): self
    {
        return clone ($this, ['code' => $code]);
    }

    /**
     * Returns a new instance with the specified human-readable message.
     *
     * @param string|null $message Descriptive error message explanation.
     *
     * @return self Cloned DTO with updated message.
     */
    #[NoDiscard]
    public function withMessage(?string $message): self
    {
        return clone ($this, ['message' => $message]);
    }

    /**
     * Returns a new instance with the specified request URI path.
     *
     * @param string|null $path Request URI path.
     *
     * @return self Cloned DTO with updated path.
     */
    #[NoDiscard]
    public function withPath(?string $path): self
    {
        return clone ($this, ['path' => $path]);
    }

    /**
     * Returns a new instance with the specified validation violations map.
     *
     * @param array<string, mixed>|null $violations Field-level validation violations map.
     *
     * @return self Cloned DTO with updated violations.
     */
    #[NoDiscard]
    public function withViolations(?array $violations): self
    {
        return clone ($this, ['violations' => $violations]);
    }

    /**
     * Returns a new instance with an added field validation violation message.
     *
     * @param string $field   Target payload field name.
     * @param string $message Violation explanation message.
     *
     * @return self Cloned DTO with the violation appended.
     */
    #[NoDiscard]
    public function addViolation(string $field, string $message): self
    {
        $violations = $this->violations ?? [];
        $fieldViolations = (isset($violations[$field]) && is_array($violations[$field])) ? $violations[$field] : [];
        $fieldViolations[] = $message;
        $violations[$field] = $fieldViolations;

        return clone ($this, ['violations' => $violations]);
    }

    /**
     * Returns the request correlation ID.
     */
    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    /**
     * Returns the occurrence timestamp.
     */
    public function getTimestamp(): DateTimeImmutable
    {
        return $this->timestamp;
    }

    /**
     * Returns the HTTP status enum.
     */
    public function getStatus(): HttpStatus
    {
        return $this->status;
    }

    /**
     * Returns the canonical HTTP error title/reason phrase.
     */
    public function getError(): string
    {
        return $this->status->phrase();
    }

    /**
     * Returns the application-specific error code.
     */
    public function getCode(): ?string
    {
        return $this->code;
    }

    /**
     * Returns the detailed human-readable error message.
     */
    public function getMessage(): ?string
    {
        return $this->message;
    }

    /**
     * Returns the request path URI where the error occurred.
     */
    public function getPath(): ?string
    {
        return $this->path;
    }

    /**
     * Returns the field-level validation violations map.
     *
     * @return array<string, mixed>|null
     */
    public function getViolations(): ?array
    {
        return $this->violations;
    }

    /**
     * Resolves standard HTTP status codes to their canonical RFC reason phrases.
     *
     * @param HttpStatus $status HTTP status enum.
     *
     * @return string Canonical reason phrase.
     */
    public static function resolveDefaultError(HttpStatus $status): string
    {
        return $status->phrase();
    }

    /**
     * @return array{
     *     request_id?: string,
     *     timestamp: string,
     *     status: int,
     *     error: string,
     *     code?: string,
     *     message?: string,
     *     path?: string,
     *     violations?: array<string, mixed>
     * }
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $data = [
            'status' => $this->status->value,
            'error' => $this->status->phrase(),
            'timestamp' => $this->timestamp->format(DateTimeInterface::ATOM),
        ];

        if ($this->code !== null) {
            $data['code'] = $this->code;
        }

        if ($this->message !== null && $this->message !== '') {
            $data['message'] = $this->message;
        }

        if ($this->violations !== null && $this->violations !== []) {
            $data['violations'] = $this->violations;
        }

        if ($this->path !== null && $this->path !== '') {
            $data['path'] = $this->path;
        }

        if ($this->requestId !== null && $this->requestId !== '') {
            $data['request_id'] = $this->requestId;
        }

        return $data;
    }
}
