<?php

declare(strict_types=1);

namespace NomadRelay\Http;

use NomadRelay\Exception\Http\MiddlewareDelegationException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Adapts a PSR-15 middleware to the request handler contract.
 *
 * Provides a single-use delegation boundary between the middleware
 * and its downstream request handler.
 *
 * Each invocation creates an independent delegation boundary,
 * allowing the same adapter to process multiple HTTP requests
 * without sharing delegation state.
 *
 * Middleware may return a response directly or delegate processing
 * to the downstream handler at most once per invocation.
 *
 * Exceptions are propagated unchanged to the surrounding pipeline.
 *
 * The adapter does not manage middleware ordering, error handling,
 * or application lifecycle.
 *
 * @internal
 */
final readonly class MiddlewareRequestHandler implements RequestHandlerInterface
{
    /**
     * Creates a middleware request handler.
     *
     * @param MiddlewareInterface $middleware Middleware to execute.
     * @param RequestHandlerInterface $next Next handler in the processing chain.
     */
    public function __construct(
        private MiddlewareInterface $middleware,
        private RequestHandlerInterface $next,
    ) {
    }

    /**
     * Processes the request through the configured middleware.
     *
     * Creates a new single-use request handler for each invocation
     * to prevent repeated and reentrant downstream delegation.
     *
     * The middleware may modify the request, return a response
     * directly, or delegate processing to the protected handler.
     *
     * The response produced by the middleware is returned unchanged.
     *
     * @param ServerRequestInterface $request Incoming HTTP request.
     * @return ResponseInterface Response produced by the middleware.
     *
     * @throws MiddlewareDelegationException If the middleware attempts
     *         to invoke the downstream handler more than once.
     */
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->middleware->process(
            $request,
            new SingleUseRequestHandler($this->next),
        );
    }
}
