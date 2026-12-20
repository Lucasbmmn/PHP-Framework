<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Util;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Utility for resolving the client IP address from HTTP request headers or server parameters.
 */
final class ClientIpResolver
{
    /**
     * Resolves the client IP address from the X-Forwarded-For header or REMOTE_ADDR server parameter.
     *
     * @param ServerRequestInterface $request Incoming HTTP request.
     *
     * @return string|null Resolved client IP address, or null if indeterminable.
     */
    public static function resolve(ServerRequestInterface $request): ?string
    {
        $forwarded = $request->getHeaderLine('X-Forwarded-For');
        if ($forwarded !== '') {
            $parts = explode(',', $forwarded);
            $ip = trim($parts[0]);
            if ($ip !== '') {
                return $ip;
            }
        }

        $serverParams = $request->getServerParams();

        return isset($serverParams['REMOTE_ADDR']) && is_string($serverParams['REMOTE_ADDR'])
            ? $serverParams['REMOTE_ADDR']
            : null;
    }
}
