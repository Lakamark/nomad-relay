# Application architecture

## Overview

The Application class represents an assembled NomadRelay application.

It provides a lightweight entry point for explicit kernel booting
and HTTP request processing through the PSR-15 contract.

## Responsibilities

- Delegate explicit application booting to the kernel.
- Delegate HTTP requests to the configured request handler.
- Preserve responses produced by the request handler.
- Propagate unhandled exceptions without modification.

## Dependencies

Application receives two dependencies through its constructor:

- Kernel
- RequestHandlerInterface

Both dependencies are provided externally.

Application does not construct or configure its dependencies.

## Application lifecycle

The kernel remains the single source of truth for the
application lifecycle.

Application does not maintain an independent lifecycle state.

Calling boot() delegates directly to the kernel.

Repeated boot attempts and startup failures are subject to
the lifecycle restrictions defined by the kernel.

## HTTP request processing

Application implements the PSR-15 RequestHandlerInterface.

Incoming PSR-7 server requests are delegated directly to
the configured request handler.

Application does not modify incoming requests or outgoing
responses.

Middleware execution, routing, error handling, and request
correlation remain the responsibility of the configured
HTTP infrastructure.

## Automatic booting

Automatic kernel booting is not performed directly by
Application.

When KernelBootMiddleware is included in the HTTP pipeline,
the kernel is booted before downstream request processing.

An already booted kernel is not booted again by the middleware.

## Dependency consistency

Application and KernelBootMiddleware must share the same
kernel instance when used together.

The application bootstrap is responsible for ensuring
this consistency.

## Execution boundaries

Application does not:

- Read HTTP requests from global variables.
- Emit HTTP responses.
- Construct the dependency injection container.
- Register or configure modules.
- Assemble the HTTP pipeline.
- Configure middleware ordering.
- Convert unhandled exceptions into HTTP responses.

These responsibilities belong to the application bootstrap,
HTTP infrastructure, or consuming project, as appropriate.

## Encapsulation

Application is a final readonly class.

Its dependencies are private and cannot be replaced after
construction.

The readonly declaration does not imply that the internal
state of its dependencies is immutable.

## Limitations

- Automatic booting depends on the configured request handler.
- Dependency consistency is not enforced by Application.
- Concurrent request processing is not guaranteed.
- Unhandled exceptions propagate to the caller.
