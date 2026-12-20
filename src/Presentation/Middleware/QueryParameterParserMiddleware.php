<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\Middleware;

use Lucasbmmn\Framework\Presentation\Parser\QueryParameterParserInterface;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Middleware that parses raw HTTP query strings into structured query parameters,
 * supporting repeated keys (?k=1&k=2), JSON arrays (?k=[1,2]), and bracket notation (?k[]=1).
 */
final readonly class QueryParameterParserMiddleware implements MiddlewareInterface
{
    /**
     * @param QueryParameterParserInterface $parser Query parameter parser instance.
     */
    public function __construct(
        private QueryParameterParserInterface $parser,
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $queryString = $request->getUri()->getQuery();
        if ($queryString !== '') {
            // Parse query string into structured array and update request immutably
            $parsed = $this->parser->parse($queryString);
            $request = $request->withQueryParams($parsed);
        }

        return $handler->handle($request);
    }
}
