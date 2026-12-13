<?php

declare(strict_types=1);

namespace NomadRelay\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Random\RandomException;

/**
 * Assigns a correlation identifier to each HTTP request.
 *
 * Shares the generated identifier with downstream components
 * and exposes it to the client through a response header.
 */
final class RequestIdMiddleware implements MiddlewareInterface
{
    /**
     * Request attribute containing the generated identifier.
     */
    public const string ATTRIBUTE = 'request_id';

    /**
     * Response header containing the generated identifier.
     */
    public const string HEADER = 'X-Request-Id';

    /**
     * Generates and propagates a request identifier.
     *
     * The identifier is generated from 16 cryptographically secure
     * random bytes and represented as a lowercase hexadecimal string.
     *
     * @throws RandomException If secure random bytes cannot be generated.
     */
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $requestId = bin2hex(random_bytes(16));

        $request = $request->withAttribute(
            self::ATTRIBUTE,
            $requestId,
        );

        $response = $handler->handle($request);

        return $response->withHeader(
            self::HEADER,
            $requestId,
        );
    }
}
