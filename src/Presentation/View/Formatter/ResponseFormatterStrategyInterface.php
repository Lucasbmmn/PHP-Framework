<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Formatter;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Psr\Http\Message\ResponseInterface;

/**
 * Strategy contract for format-specific HTTP response serialization.
 */
interface ResponseFormatterStrategyInterface
{
    /**
     * Checks if this strategy supports the given format (e.g. 'json', 'html', 'xml').
     *
     * @param string $format Format identifier or MIME type.
     *
     * @return bool True if supported.
     */
    public function supports(string $format): bool;

    /**
     * Formats raw data into a PSR-7 HTTP Response.
     *
     * @param mixed                $data    Raw data payload (DTO, object, array, string, or null).
     * @param HttpStatus           $status  HTTP status.
     * @param array<string, mixed> $options Format-specific options (e.g. 'template', 'engine').
     *
     * @return ResponseInterface Formatted PSR-7 HTTP response.
     */
    public function format(
        mixed $data,
        HttpStatus $status = HttpStatus::OK,
        array $options = [],
    ): ResponseInterface;
}
