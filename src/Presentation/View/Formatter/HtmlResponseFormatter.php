<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Formatter;

use Lucasbmmn\Framework\Presentation\Enum\HttpStatus;
use Lucasbmmn\Framework\Presentation\View\Renderer\ViewRendererInterface;
use Override;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Stringable;

/**
 * Response formatter strategy that compiles and outputs HTML HTTP responses via a view renderer.
 */
final readonly class HtmlResponseFormatter implements ResponseFormatterStrategyInterface
{
    /**
     * @param ResponseFactoryInterface $responseFactory PSR-17 factory for generating HTTP responses.
     * @param ViewRendererInterface    $viewRenderer    View renderer used to render templates or content.
     */
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private ViewRendererInterface $viewRenderer,
    ) {}

    #[Override]
    public function supports(string $format): bool
    {
        return in_array(strtolower($format), [
            'html',
            'htm',
            'text/html',
            'application/xhtml+xml',
        ], true);
    }

    #[Override]
    public function format(
        mixed $data,
        HttpStatus $status = HttpStatus::OK,
        array $options = [],
    ): ResponseInterface {
        $response = $this->responseFactory->createResponse($status->value)
            ->withHeader('Content-Type', 'text/html; charset=utf-8');

        $template = isset($options['template']) && is_string($options['template']) ? $options['template'] : null;
        $engine = isset($options['engine']) && is_string($options['engine']) ? $options['engine'] : null;

        $htmlContent = match (true) {
            $template !== null => $this->viewRenderer->render($template, $data, $engine),
            is_string($data) => $data,
            $data === null => '',
            is_scalar($data), $data instanceof Stringable => (string) $data,
            default => json_encode($data, JSON_THROW_ON_ERROR),
        };

        $response->getBody()->write($htmlContent);

        return $response;
    }
}
