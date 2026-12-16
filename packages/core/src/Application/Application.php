<?php

declare(strict_types=1);

namespace NomadRelay\Application;

use NomadRelay\Kernel;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Represents the assembled NomadRelay application.
 *
 * Coordinates the application lifecycle and delegates HTTP request
 * processing to an externally configured request handler.
 *
 * The application does not construct its dependencies or manage
 * HTTP request creation and response emission.
 */
final readonly class Application implements RequestHandlerInterface
{
    /**
     * Creates an application with its assembled dependencies.
     *
     * @param Kernel $kernel Kernel responsible for the module lifecycle.
     * @param RequestHandlerInterface $handler HTTP request handler.
     */
    public function __construct(
        private Kernel $kernel,
        private RequestHandlerInterface $handler,
    ) {
    }

    /**
     * Boots the application kernel.
     *
     * Kernel lifecycle restrictions and startup failures are
     * propagated to the caller without modification.
     */
    public function boot(): void
    {
        $this->kernel->boot();
    }

    /**
     * Delegates an incoming HTTP request to the configured request handler.
     *
     * The application does not modify the incoming request or the
     * returned response. Middleware execution and automatic kernel
     * booting are delegated to the configured HTTP infrastructure.
     *
     * Unhandled exceptions are propagated to the caller.
     *
     * @param ServerRequestInterface $request Incoming HTTP request.
     *
     * @return ResponseInterface Response produced by the request handler.
     */
    public function handle(
        ServerRequestInterface $request,
    ): ResponseInterface {
        return $this->handler->handle($request);
    }
}
