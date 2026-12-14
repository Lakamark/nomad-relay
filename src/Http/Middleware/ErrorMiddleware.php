<?php

declare(strict_types=1);

namespace NomadRelay\Http\Middleware;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

/**
 * Handles unexpected failures during HTTP request processing.
 *
 * Acts as an error boundary by catching throwables originating
 * from downstream request processing.
 *
 * Reports the original failure through a PSR-3 logger and
 * returns a generic JSON response without exposing internal
 * error details.
 *
 * Request attribute access and logging failures are isolated
 * independently to preserve error response generation.
 *
 * Multiple instances may be composed within the same HTTP
 * pipeline to establish independent error boundaries.
 *
 * The middleware does not retry downstream processing.
 * Failures occurring during error response generation are
 * propagated to the surrounding execution context.
 */
final readonly class ErrorMiddleware implements MiddlewareInterface
{
    /**
     * Initializes the error handling middleware.
     */
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * Delegates the request to the next handler.
     *
     * Successful responses are returned without modification.
     * Downstream failures are reported and converted into
     * generic HTTP 500 JSON responses.
     *
     * Request correlation is included in the logging context
     * when the identifier is available.
     *
     * Downstream processing is never retried after a failure.
     *
     * @param ServerRequestInterface $request Incoming HTTP request.
     * @param RequestHandlerInterface $handler Downstream request handler.
     * @return ResponseInterface Original or generated error response.
     *
     * @throws Throwable If error response generation fails.
     */
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        try {
            return $handler->handle($request);
        } catch (Throwable $cause) {
            $this->reportFailure($request, $cause);

            return $this->createErrorResponse();
        }
    }

    /**
     * Reports an unexpected failure using the original throwable
     * and the request identifier when available.
     *
     * Request attribute access and logging failures are isolated
     * independently to preserve error reporting whenever possible.
     *
     * Neither failure must prevent error response generation.
     *
     * @param ServerRequestInterface $request Original HTTP request.
     * @param Throwable $cause Original failure.
     */
    private function reportFailure(
        ServerRequestInterface $request,
        Throwable $cause,
    ): void {
        $context = ['exception' => $cause];

        try {
            $requestId = $request->getAttribute(
                RequestIdMiddleware::ATTRIBUTE,
            );

            if (is_string($requestId) && $requestId !== '') {
                $context['request_id'] = $requestId;
            }
        } catch (Throwable) {
            // Request attribute access failures must not prevent error reporting.
        }

        try {
            $this->logger->error(
                'Unexpected failure while handling an HTTP request.',
                $context,
            );
        } catch (Throwable) {
            // Logging failures must not prevent error response generation.
        }
    }

    /**
     * Creates a generic JSON response for an unexpected failure.
     */
    private function createErrorResponse(): ResponseInterface
    {
        $response = $this->responseFactory
            ->createResponse(500)
            ->withHeader('Content-Type', 'application/json');

        $response->getBody()->write(
            '{"error":"Internal server error"}',
        );

        return $response;
    }
}
