<?php

declare(strict_types=1);

namespace NomadRelay\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Adapts a PSR-15 middleware to a request handler.
 *
 * Connects a middleware to the next request handler,
 * allowing multiple middleware instances to form a processing chain.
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
     * Delegates the request to the middleware.
     *
     * The middleware decides whether to forward the request
     * to the next handler or return a response directly.
     */
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->middleware->process($request, $this->next);
    }
}
