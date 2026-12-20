<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Processor;

use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProviderInterface;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Override;

/**
 * Monolog processor injecting the current request ID into the extra context of each record.
 */
final readonly class RequestIdProcessor implements ProcessorInterface
{
    /**
     * @param RequestIdProviderInterface $requestIdProvider Provider for the current request correlation identifier.
     */
    public function __construct(
        private RequestIdProviderInterface $requestIdProvider,
    ) {}

    #[Override]
    public function __invoke(LogRecord $record): LogRecord
    {
        $extra = $record->extra;
        $extra['request_id'] = $this->requestIdProvider->getRequestId();

        return $record->with(extra: $extra);
    }
}
