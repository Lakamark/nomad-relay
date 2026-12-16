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
 * through a request attribute and exposes it to the client
 * through a response header.
 *
 * Generates a new identifier for each invocation without
 * trusting client-provided correlation identifiers.
 *
 * Does not retain correlation state between HTTP requests.
 *
 * When composed with error handling middleware, an outer
 * error boundary can handle failures occurring during
 * identifier generation or propagation.
 *
 * An inner error boundary can preserve request correlation
 * when downstream processing fails.
 *
 * The middleware does not handle exceptions or retry
 * downstream request processing.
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
     * The identifier is attached to the request before delegation
     * and to the response after downstream processing completes.
     *
     * The original request and response are not modified directly.
     *
     * Exceptions are propagated to the surrounding pipeline.
     *
     * @param ServerRequestInterface $request Incoming HTTP request.
     * @param RequestHandlerInterface $handler Downstream request handler.
     * @return ResponseInterface Response containing the correlation identifier.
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
