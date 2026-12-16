<?php

declare(strict_types=1);

namespace NomadRelay\Http;

use NomadRelay\Exception\Http\InvalidMiddlewareException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Encapsulates an ordered PSR-15 middleware processing pipeline.
 *
 * The middleware chain is assembled once during construction and
 * remains structurally immutable throughout the pipeline's lifetime.
 *
 * Middlewares are executed in their declaration order, with the
 * first middleware acting as the outermost request handler.
 *
 * Each middleware may modify the request or response, terminate
 * processing early by returning its own response, or delegate
 * processing to the next handler at most once per invocation.
 *
 * Repeated and reentrant downstream delegation attempts are
 * rejected by a single-use delegation boundary.
 *
 * Delegation state is isolated between middleware invocations
 * and is not retained across successive HTTP requests.
 *
 * Unhandled exceptions propagate to the caller.
 *
 * The pipeline does not prevent infinite loops within middleware
 * implementations, independent pipeline reentry, or repeated
 * side effects performed directly by middleware.
 *
 * The pipeline is independent of routing, kernel lifecycle,
 * dependency injection, and HTTP message implementations.
 */
final readonly class HttpPipeline implements RequestHandlerInterface
{
    /**
     * Entry point of the assembled middleware chain.
     *
     * When no middleware is configured, this property references
     * the terminal request handler directly.
     */
    private RequestHandlerInterface $handler;

    /**
     * Initializes and assembles the HTTP middleware pipeline.
     *
     * All middleware instances are validated before the chain
     * is assembled.
     *
     * Middlewares are wrapped around the terminal request handler
     * in reverse order to preserve their declared execution order.
     *
     * The resulting chain cannot be reconfigured after construction.
     *
     * @param RequestHandlerInterface $handler Terminal request handler.
     * @param list<MiddlewareInterface> $middlewares Ordered middleware
     *        instances, from the outermost to the innermost middleware.
     *
     * @throws InvalidMiddlewareException If the middleware collection
     *          is not a list or contains an invalid middleware.
     */
    public function __construct(
        RequestHandlerInterface $handler,
        array $middlewares = [],
    ) {
        $this->validateMiddlewares($middlewares);

        foreach (array_reverse($middlewares) as $middleware) {
            $handler = new MiddlewareRequestHandler(
                $middleware,
                $handler,
            );
        }

        $this->handler = $handler;
    }

    /**
     * Processes an HTTP request through the assembled middleware chain.
     *
     * Processing begins with the outermost middleware, or directly
     * with the terminal request handler when the chain is empty.
     *
     * Exceptions that are not handled by a middleware propagate
     * to the caller without being intercepted by the pipeline.
     *
     * @param ServerRequestInterface $request Incoming HTTP request.
     *
     * @return ResponseInterface Response produced by the middleware
     *         chain or the terminal request handler.
     */
    public function handle(
        ServerRequestInterface $request,
    ): ResponseInterface {
        return $this->handler->handle($request);
    }

    /**
     * Validates the middleware collection before pipeline assembly.
     *
     * The collection must be a sequentially indexed list starting
     * at zero. Each element must implement the PSR-15 middleware
     * contract.
     *
     * Validation is performed before assembling the middleware chain
     * to prevent invalid pipeline configurations.
     *
     * @param array<array-key, mixed> $middlewares Middleware collection
     *        to validate.
     *
     * @throws InvalidMiddlewareException If the collection is not a list
     *         or contains an element that does not implement
     *         MiddlewareInterface.
     */
    private function validateMiddlewares(array $middlewares): void
    {
        if (!array_is_list($middlewares)) {
            throw new InvalidMiddlewareException(
                'Middleware collection must be a list.',
            );
        }

        foreach ($middlewares as $index => $middleware) {
            if (!$middleware instanceof MiddlewareInterface) {
                throw new InvalidMiddlewareException(
                    sprintf(
                        'Middleware at index %d must implement MiddlewareInterface.',
                        $index,
                    ),
                );
            }
        }
    }
}
