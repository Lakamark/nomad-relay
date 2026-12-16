<?php

declare(strict_types=1);

namespace NomadRelay\Http;

use NomadRelay\Exception\Http\MiddlewareDelegationException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Protects a request handler against repeated and reentrant delegation.
 *
 * Allows at most one invocation of the wrapped request handler,
 * regardless of whether the invocation succeeds or fails.
 *
 * Each instance is intended for a single middleware execution.
 * It must not be reused across independent middleware executions
 * or HTTP requests.
 *
 * The handler preserves the original request, response, and
 * exceptions without modification.
 *
 * This protection does not prevent infinite loops within
 * middleware implementations or independent pipeline reentry.
 *
 * @internal
 */
final class SingleUseRequestHandler implements RequestHandlerInterface
{
    /**
     * Indicates whether delegation has already been attempted.
     *
     * Once consumed, the handler cannot be reset or reused.
     */
    private bool $consumed = false;

    /**
     * Initializes a single-use delegation boundary.
     *
     * @param RequestHandlerInterface $handler Handler responsible
     *        for downstream request processing.
     */
    public function __construct(
        private readonly RequestHandlerInterface $handler,
    ) {
    }

    /**
     * Delegates the request to the wrapped handler at most once.
     *
     * Marks the handler as consumed before invoking the wrapped
     * handler to prevent repeated and reentrant delegation,
     * including when downstream processing fails.
     *
     * Returns the original response without modification.
     * Exceptions originating from the wrapped handler are
     * propagated unchanged.
     *
     * @param ServerRequestInterface $request Request to delegate.
     * @return ResponseInterface Response produced by the wrapped handler.
     *
     * @throws MiddlewareDelegationException If delegation
     *         has already been attempted.
     */
    public function handle(
        ServerRequestInterface $request,
    ): ResponseInterface {
        if ($this->consumed) {
            throw new MiddlewareDelegationException(
                'The next request handler has already been invoked.',
            );
        }

        $this->consumed = true;

        return $this->handler->handle($request);
    }
}
