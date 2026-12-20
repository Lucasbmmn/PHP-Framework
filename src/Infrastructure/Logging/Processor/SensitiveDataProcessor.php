<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Processor;

use Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer\SensitiveDataRedactorInterface;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Override;

/**
 * Monolog processor sanitizing sensitive PII, credentials, and secrets from record message, context, and extra fields.
 */
final readonly class SensitiveDataProcessor implements ProcessorInterface
{
    /**
     * @param SensitiveDataRedactorInterface $redactor Data redactor implementation.
     */
    public function __construct(
        private SensitiveDataRedactorInterface $redactor,
    ) {}

    #[Override]
    public function __invoke(LogRecord $record): LogRecord
    {
        /** @var array<string, mixed> $context */
        $context = $record->context;

        /** @var array<string, mixed> $extra */
        $extra = $record->extra;

        $sanitizedContext = $this->redactor->sanitizeContext($context);
        $message = $this->redactor->sanitizeString($record->message);
        $sanitizedExtra = $this->redactor->sanitizeArray($extra);

        return $record->with(message: $message, context: $sanitizedContext, extra: $sanitizedExtra);
    }
}
