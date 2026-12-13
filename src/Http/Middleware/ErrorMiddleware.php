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
 * Reports failures through a PSR-3 logger and returns generic
 * JSON responses without exposing internal error details.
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
     * Unexpected failures are reported and converted into
     * generic JSON responses.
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
     * Logging failures are isolated to prevent them from
     * interrupting error response generation.
     */
    private function reportFailure(
        ServerRequestInterface $request,
        Throwable $cause,
    ): void {
        $context = ['exception' => $cause];

        $requestId = $request->getAttribute(
            RequestIdMiddleware::ATTRIBUTE,
        );

        if (is_string($requestId) && $requestId !== '') {
            $context['request_id'] = $requestId;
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
