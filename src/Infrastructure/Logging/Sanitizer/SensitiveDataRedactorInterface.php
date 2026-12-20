<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer;

/**
 * Contract for redacting sensitive PII, secrets, and credentials in strings, arrays, and JSON payloads.
 */
interface SensitiveDataRedactorInterface
{
    /**
     * Applies configured regex patterns to sanitize a raw string.
     *
     * @param string $value String containing potentially sensitive content.
     *
     * @return string Sanitized string with sensitive tokens masked.
     */
    public function sanitizeString(string $value): string;

    /**
     * Sanitizes an array of data, masking sensitive keys and applying regex patterns to string values.
     *
     * @param array<string, mixed> $data Array containing potentially sensitive keys or values.
     *
     * @return array<string, mixed> Sanitized array with sensitive elements masked.
     */
    public function sanitizeArray(array $data): array;

    /**
     * Sanitizes a log context array, preserving Throwables for PSR-3 exception normalization.
     *
     * @param array<string, mixed> $context Context map to sanitize.
     *
     * @return array<string, mixed> Sanitized context array.
     */
    public function sanitizeContext(array $context): array;

    /**
     * Redacts PII and sensitive key-value pairs in JSON or plain text body strings.
     *
     * @param string $body Raw request or response body content.
     *
     * @return string Redacted body string.
     */
    public function sanitizeBody(string $body): string;
}
