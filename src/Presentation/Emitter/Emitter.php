<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Emitter;

use Override;
use Psr\Http\Message\ResponseInterface;

/**
 * Standard SAPI HTTP response emitter sending headers, status line, and body chunks.
 */
final readonly class Emitter implements EmitterInterface
{
    #[Override]
    public function emit(ResponseInterface $response): void
    {
        if (!headers_sent()) {
            // Send HTTP Status Line
            header(sprintf(
                'HTTP/%s %s %s',
                $response->getProtocolVersion(),
                $response->getStatusCode(),
                $response->getReasonPhrase(),
            ), true, $response->getStatusCode());

            // Send HTTP Headers
            foreach ($response->getHeaders() as $name => $values) {
                // PSR-7 allows multiple values for a single header name
                foreach ($values as $value) {
                    header("$name: $value", false);
                }
            }
        }

        // Send Body
        // RFC 7230: 1xx, 204, and 304 responses MUST NOT include a message body.
        $statusCode = $response->getStatusCode();
        $statusesWithoutBody = [204, 205, 304];
        if (!in_array($statusCode, $statusesWithoutBody, true) && $statusCode >= 200) {
            echo $response->getBody();
        }

        /** @codeCoverageIgnoreStart */
        // Flush HTTP connection so browser/client receives response immediately (SAPI-dependent)
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (PHP_SAPI !== 'cli') {
            if (ob_get_level() > 0) {
                ob_end_flush();
            }
            flush();
        }

        /** @codeCoverageIgnoreEnd */
    }
}
