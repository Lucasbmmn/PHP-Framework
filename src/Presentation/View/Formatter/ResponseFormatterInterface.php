<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Formatter;

use Lucasbmmn\Framework\Exception\InvalidArgumentException;
use Lucasbmmn\Framework\Exception\LogicException;
use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Psr\Http\Message\ResponseInterface;

/**
 * Contract for serializing arbitrary data into PSR-7 HTTP response representations.
 */
interface ResponseFormatterInterface
{
    /**
     * Checks if this formatter or registry supports the given format identifier or MIME type.
     *
     * @param string $format Format identifier or MIME type (e.g. 'json', 'text/html').
     *
     * @return bool True if supported.
     */
    public function supports(string $format): bool;

    /**
     * Formats data using a matching strategy for the requested format.
     *
     * @param mixed                $data    Raw payload (DTO, object, array, string, or null).
     * @param string               $format  Target format (e.g. 'json', 'html', 'xml').
     * @param HttpStatus           $status  HTTP status.
     * @param array<string, mixed> $options Format-specific options (e.g. 'template', 'engine').
     *
     * @return ResponseInterface Formatted PSR-7 HTTP response.
     *
     * @throws InvalidArgumentException When the requested format is not supported.
     * @throws LogicException           When no response formatters are registered.
     */
    public function format(
        mixed $data,
        string $format = 'json',
        HttpStatus $status = HttpStatus::OK,
        array $options = [],
    ): ResponseInterface;
}
