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
 * Provides an error handling boundary for the HTTP pipeline.
 *
 * Converts unexpected failures into generic HTTP error responses
 * while preserving the original cause for internal diagnostics.
 */
final readonly class ErrorMiddleware implements MiddlewareInterface
{
    /**
     * Creates the error middleware.
     *
     * @param ResponseFactoryInterface $responseFactory Factory for HTTP error responses.
     * @param LoggerInterface $logger Logger used to report unexpected failures.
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
            $this->reportFailure($cause);

            return $this->createErrorResponse();
        }
    }

    /**
     * Reports an unexpected failure using the original throwable.
     *
     * Logging failures are isolated to prevent them from
     * interrupting error response generation.
     */
    private function reportFailure(Throwable $cause): void
    {
        try {
            $this->logger->error(
                'Unexpected failure while handling an HTTP request.',
                ['exception' => $cause],
            );
        } catch (Throwable) {
            // Logging failures must not prevent error response generation.
        }
    }

    /**
     * Creates a generic JSON response without exposing internal error details.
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
