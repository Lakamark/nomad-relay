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

## HTTP error boundaries

Application delegates error handling to the configured HTTP infrastructure.

The recommended HTTP pipeline uses two independent error boundaries:

```text
Application
    HttpPipeline
        ErrorMiddleware (outer boundary)
            RequestIdMiddleware
                ErrorMiddleware (inner boundary)
                    KernelBootMiddleware
                        Community middleware
                            RouterRequestHandler
```

The outer boundary handles failures occurring during request identifier
generation and propagation, as well as failures escaping the inner boundary.

The inner boundary handles unexpected downstream failures while preserving
request correlation when available.

A failure occurring before kernel boot does not trigger module initialization.

An unexpected HTTP processing failure does not change the lifecycle state
of an already booted kernel.

Application remains capable of processing subsequent requests when the
kernel remains operational.

Application does not enforce this middleware composition or provide
its own error handling boundary.

See [HTTP infrastructure](http.md) for middleware responsibilities,
execution order, and error handling limitations.

## Automatic booting

Automatic kernel booting is not performed directly by
Application.

When KernelBootMiddleware is included in the HTTP pipeline,
the kernel is booted before downstream request processing.

An already booted kernel is not booted again by the middleware.

## Dependency consistency

Application and KernelBootMiddleware must share the same
kernel instance when used together.

The kernel and router must use the same loaded module instances
when those modules participate in HTTP routing.

The application assembly layer is responsible for ensuring
dependency consistency.

Application does not validate or reconstruct its dependencies.

This responsibility belongs to the application bootstrap or
a dedicated application factory.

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
- Middleware ordering is not enforced by Application.
- Error handling depends on the configured HTTP infrastructure.
- Failed kernel instances cannot be recovered automatically.
- Previously completed side effects are not rolled back.
- Concurrent request processing is not guaranteed.
- Unhandled exceptions propagate to the caller.
