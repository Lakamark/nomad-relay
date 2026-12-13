<?php

declare(strict_types=1);

namespace NomadRelay\Http\Middleware;

use NomadRelay\Kernel;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Ensures that the kernel is booted before request delegation.
 */
final readonly class KernelBootMiddleware implements MiddlewareInterface
{
    /**
     * Initializes the middleware with the application kernel.
     */
    public function __construct(private Kernel $kernel)
    {
    }

    /**
     * Boots the kernel when necessary and delegates the request.
     *
     * Kernel boot failures propagate to the upstream middleware.
     */
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        if (!$this->kernel->isBooted()) {
            $this->kernel->boot();
        }

        return $handler->handle($request);
    }
}
