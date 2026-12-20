<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Formatter;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Registry and coordinator for response formatters, selecting the strategy matching the requested format.
 */
final readonly class ResponseFormatterRegistry implements ResponseFormatterInterface
{
    /** @var list<ResponseFormatterStrategyInterface> */
    private array $formatters;

    /**
     * @param LoggerInterface                              $logger     Logger for recording formatter events.
     * @param iterable<ResponseFormatterStrategyInterface> $formatters Collection of available response formatters.
     */
    public function __construct(
        private LoggerInterface $logger,
        iterable $formatters = [],
    ) {
        $this->formatters = array_values(is_array($formatters) ? $formatters : iterator_to_array($formatters, false));
    }

    #[Override]
    public function supports(string $format): bool
    {
        return array_find(
            $this->formatters,
            static fn (ResponseFormatterStrategyInterface $f) => $f->supports($format),
        ) !== null;
    }

    #[Override]
    public function format(
        mixed $data,
        string $format = 'json',
        HttpStatus $status = HttpStatus::OK,
        array $options = [],
    ): ResponseInterface {
        $formatter = $this->getFormatter($format);
        $this->logger->debug('Formatting response', [
            'format' => $format,
            'formatter' => $formatter::class,
            'status' => $status->value,
        ]);

        return $formatter->format($data, $status, $options);
    }

    /**
     * Resolves the matching format strategy or throws if unsupported.
     *
     * @param string $format Requested response format name or MIME type.
     *
     * @return ResponseFormatterStrategyInterface Matched formatter strategy.
     *
     * @throws LogicException           When no response formatters are registered in the registry.
     * @throws InvalidArgumentException When no registered formatter supports the requested format.
     */
    private function getFormatter(string $format): ResponseFormatterStrategyInterface
    {
        if ($this->formatters === []) {
            $this->logger->error('No response formatters registered in registry');

            throw new LogicException('No response formatters registered in registry.');
        }

        $formatter = array_find($this->formatters, static fn (ResponseFormatterStrategyInterface $f) => $f->supports($format));
        if ($formatter !== null) {
            return $formatter;
        }

        $this->logger->warning("Unsupported response format '$format' requested", [
            'format' => $format,
        ]);

        throw new InvalidArgumentException("Unsupported response format '$format'.");
    }
}
