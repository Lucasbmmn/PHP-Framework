<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Logging;

use Lucasbmmn\Framework\Infrastructure\Logging\Property\RedactionProperties;
use Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer\SensitiveDataRedactor;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SensitiveDataRedactorTest extends TestCase
{
    public function testSanitizeStringWithRegexPatterns(): void
    {
        $props = new RedactionProperties(
            regexPatterns: [
                'credit_card' => '/\b\d{4}-\d{4}-\d{4}-\d{4}\b/',
                'jwt' => '/eyJ[a-zA-Z0-9_-]+\.eyJ[a-zA-Z0-9_-]+\.[a-zA-Z0-9_-]+/',
            ],
        );
        $redactor = new SensitiveDataRedactor($props);

        $input = 'Here is token eyJhbGciOi.eyJzdWIiOi.abc123xyz and card 1111-2222-3333-4444.';
        $sanitized = $redactor->sanitizeString($input);

        self::assertSame('Here is token [REDACTED_JWT] and card [REDACTED_CREDIT_CARD].', $sanitized);
    }

    public function testSanitizeArrayMasksSensitiveKeysAndAppliesRegex(): void
    {
        $props = new RedactionProperties(
            bodyKeys: ['password', 'card_number'],
            regexPatterns: [
                'email' => '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/',
            ],
        );
        $redactor = new SensitiveDataRedactor($props);

        $data = [
            'username' => 'alice',
            'email' => 'alice@example.com',
            'password' => 'supersecret',
            'nested' => [
                'card_number' => '1234-5678-9012-3456',
                'description' => 'Contact alice@example.com for info',
            ],
        ];

        $sanitized = $redactor->sanitizeArray($data);

        self::assertSame('alice', $sanitized['username']);
        self::assertSame('[REDACTED_EMAIL]', $sanitized['email']);
        self::assertSame('[REDACTED]', $sanitized['password']);
        self::assertIsArray($sanitized['nested']);
        self::assertSame('[REDACTED]', $sanitized['nested']['card_number']);
        self::assertSame('Contact [REDACTED_EMAIL] for info', $sanitized['nested']['description']);
    }

    public function testSanitizeContextPreservesThrowables(): void
    {
        $props = new RedactionProperties(bodyKeys: ['secret']);
        $redactor = new SensitiveDataRedactor($props);

        $exception = new RuntimeException('Error occurred');
        $context = [
            'user' => 'bob',
            'secret' => 'top_secret',
            'exception' => $exception,
        ];

        $sanitized = $redactor->sanitizeContext($context);

        self::assertSame('bob', $sanitized['user']);
        self::assertSame('[REDACTED]', $sanitized['secret']);
        self::assertSame($exception, $sanitized['exception']);
    }

    public function testSanitizeBodyWithValidJson(): void
    {
        $props = new RedactionProperties(bodyKeys: ['token', 'password']);
        $redactor = new SensitiveDataRedactor($props);

        $json = json_encode([
            'status' => 'ok',
            'token' => 'my-secret-token',
            'user' => [
                'name' => 'Charlie',
                'password' => 'charlie123',
            ],
        ]);

        $sanitized = $redactor->sanitizeBody((string) $json);
        $decoded = json_decode($sanitized, true);

        self::assertIsArray($decoded);
        self::assertSame('ok', $decoded['status']);
        self::assertSame('[REDACTED]', $decoded['token']);
        self::assertIsArray($decoded['user']);
        self::assertSame('Charlie', $decoded['user']['name']);
        self::assertSame('[REDACTED]', $decoded['user']['password']);
    }

    public function testSanitizeBodyWithPlainTextFallsBackToRegex(): void
    {
        $props = new RedactionProperties(
            regexPatterns: [
                'credit_card' => '/\b\d{4}-\d{4}-\d{4}-\d{4}\b/',
            ],
        );
        $redactor = new SensitiveDataRedactor($props);

        $plainText = 'Card details: 5555-6666-7777-8888.';
        $sanitized = $redactor->sanitizeBody($plainText);

        self::assertSame('Card details: [REDACTED_CREDIT_CARD].', $sanitized);
    }

    public function testDefaultPropertiesRedaction(): void
    {
        $redactor = new SensitiveDataRedactor(new RedactionProperties());

        $data = [
            'user_id' => 42,
            'email' => 'alice@example.com',
            'phone' => '+1234567890',
            'password' => 'secretPassword123',
            'ssn' => '123-45-6789',
            'nir' => '1850575123456',
            'iban' => 'FR7630006000011234567890189',
            'card_number' => '4111 2222 3333 4444',
            'note' => 'Email me at support@example.com or use Bearer mytoken123',
        ];

        $sanitized = $redactor->sanitizeArray($data);

        self::assertSame(42, $sanitized['user_id']);
        self::assertSame('[REDACTED]', $sanitized['email']);
        self::assertSame('[REDACTED]', $sanitized['phone']);
        self::assertSame('[REDACTED]', $sanitized['password']);
        self::assertSame('[REDACTED]', $sanitized['ssn']);
        self::assertSame('[REDACTED]', $sanitized['nir']);
        self::assertSame('[REDACTED]', $sanitized['iban']);
        self::assertSame('[REDACTED]', $sanitized['card_number']);
        self::assertIsString($sanitized['note']);
        self::assertStringContainsString('[REDACTED_EMAIL]', $sanitized['note']);
        self::assertStringContainsString('[REDACTED_BEARER]', $sanitized['note']);
    }

    public function testSanitizeArrayMasksPdoNamedParametersAndHeaders(): void
    {
        $redactor = new SensitiveDataRedactor(new RedactionProperties());

        $pdoParams = [
            ':id' => 123,
            ':password' => 'secret_db_pass',
            ':token' => 'session_token_xyz',
            ':email' => 'admin@example.com',
        ];

        $sanitized = $redactor->sanitizeArray($pdoParams);

        self::assertSame(123, $sanitized[':id']);
        self::assertSame('[REDACTED]', $sanitized[':password']);
        self::assertSame('[REDACTED]', $sanitized[':token']);
        self::assertSame('[REDACTED]', $sanitized[':email']);
    }

    public function testSanitizeStringRedactsUrlQueryParams(): void
    {
        $redactor = new SensitiveDataRedactor(new RedactionProperties());

        $url = 'https://api.example.com/v1/checkout?token=sec123&api_key=key_456&item=book';
        $sanitized = $redactor->sanitizeString($url);

        self::assertSame('https://api.example.com/v1/checkout?token=[REDACTED]&api_key=[REDACTED]&item=book', $sanitized);
    }

    public function testSanitizeStringWithoutQueryParams(): void
    {
        $props = new RedactionProperties(queryParams: []);
        $redactor = new SensitiveDataRedactor($props);

        $url = 'https://api.example.com/v1/checkout?token=sec123&api_key=key_456';
        $sanitized = $redactor->sanitizeString($url);

        self::assertSame('https://api.example.com/v1/checkout?token=sec123&api_key=key_456', $sanitized);
    }
}
