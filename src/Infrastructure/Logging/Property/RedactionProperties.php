<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Property;

use Lucasbmmn\Framework\Property\Attribute\Property;

/**
 * Configuration properties defining sensitive headers, query parameters, body keys, and regex patterns for log sanitization.
 */
#[Property('logger.redaction')]
final readonly class RedactionProperties
{
    /**
     * @param list<string>          $headers       HTTP headers to redact from logs.
     * @param list<string>          $queryParams   URL query parameter keys to redact.
     * @param list<string>          $bodyKeys      Payload keys to redact in body arrays and JSON.
     * @param array<string, string> $regexPatterns Regex patterns matched against strings for token/PII masking.
     */
    public function __construct(
        private array $headers = [
            'authorization',
            'x-api-key',
            'cookie',
            'set-cookie',
            'x-auth-token',
            'proxy-authorization',
        ],
        private array $queryParams = [
            'token',
            'api_key',
            'apikey',
            'secret',
            'password',
            'access_token',
            'refresh_token',
            'client_secret',
        ],
        private array $bodyKeys = [
            'password',
            'password_confirmation',
            'secret',
            'card_number',
            'cvv',
            'cvc',
            'access_token',
            'refresh_token',
            'client_secret',
            'private_key',
            'ssn',
            'social_security_number',
            'nir',
            'iban',
            'bic',
            'email',
            'phone',
            'phone_number',
        ],
        private array $regexPatterns = [
            'bearer' => '/bearer\s+[a-z0-9._-]+/i',
            'jwt' => '/\beyJ[A-Za-z0-9-_=]+\.[A-Za-z0-9-_=]+\.?[A-Za-z0-9-_.+\/=]*\b/',
            'iban' => '/\b[A-Z]{2}\d{2}[A-Z0-9]{11,30}\b/i',
            'french_ssn' => '/\b[12]\d{2}(?:0[1-9]|1[0-2])\d{8,9}\b/',
            'credit_card' => '/\b(?:\d{4}[ -]?){3}\d{1,4}\b/',
            'email' => '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/',
        ],
    ) {}

    /**
     * @return list<string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * @return list<string>
     */
    public function getQueryParams(): array
    {
        return $this->queryParams;
    }

    /**
     * @return list<string>
     */
    public function getBodyKeys(): array
    {
        return $this->bodyKeys;
    }

    /**
     * @return array<string, string>
     */
    public function getRegexPatterns(): array
    {
        return $this->regexPatterns;
    }
}
