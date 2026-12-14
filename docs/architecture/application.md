# Application architecture

## Overview

NomadRelay Core provides reusable PHP infrastructure for building modular applications. The official NomadRelay Skeleton
is one consumer of the Core, not a requirement for using it. Developers can build their own applications using the
public PHP API.

```mermaid
flowchart TD
    Official[Official NomadRelay Skeleton] --> Core[NomadRelay Core]
    Custom[Custom application] --> Core
    Core --> Factory[ApplicationFactory]
    Factory --> App[Application]
```

`Application` represents an assembled NomadRelay application. It provides a lightweight entry point for explicit kernel
booting and HTTP request processing through the PSR-15 contract.

`ApplicationFactory` provides the standard assembly mechanism without requiring a particular project structure or
dependency injection container implementation.

## Application responsibilities

- Delegate explicit application booting to the kernel.
- Delegate HTTP requests to the configured request handler.
- Preserve responses produced by the request handler.
- Propagate unhandled exceptions without modification.

Application receives a `Kernel` and a `RequestHandlerInterface` through its constructor. It does not construct or
configure these dependencies.

## Application factory

`ApplicationFactory` coordinates the construction of the kernel, router, HTTP message bridge, and middleware pipeline.

### Dependencies

| Dependency                      | Responsibility                                             |
|---------------------------------|------------------------------------------------------------|
| `ModuleLoaderFactory`           | Resolve enabled modules using the configured container.    |
| `ResponseFactoryInterface`      | Create PSR-7 responses.                                    |
| `StreamFactoryInterface`        | Create PSR-7 streams.                                      |
| `UploadedFileFactoryInterface`  | Create PSR-7 uploaded files.                               |
| `ServerRequestFactoryInterface` | Create PSR-7 server requests.                              |
| `LoggerInterface`               | Report unexpected HTTP failures; defaults to `NullLogger`. |

### Assembly process

The `create()` method accepts a module registry, optional application routes, and optional community middleware
definitions.

```mermaid
flowchart TD
    Input[Module registry, application routes and community middleware] --> Validate[Validate community middleware definitions]
    Validate -->|Invalid| Reject[Throw InvalidMiddlewareDefinitionException]
    Validate -->|Valid| Loader[Create module loader]
    Loader --> Kernel[Create kernel]
    Loader --> Router[Create router with the same module instances]
    Router --> Handler[Create RouterRequestHandler and HTTP bridge]
    Kernel --> BuiltIn[Create built-in middleware]
    BuiltIn --> Pipeline[Assemble HTTP pipeline]
    Handler --> Pipeline
    Pipeline --> App[Return Application]
    Kernel --> App
```

Community middleware validation occurs before enabled modules are resolved. The factory resolves enabled modules through
the module loader factory and shares the resulting module instances between the kernel and router.

The application is assembled without booting its kernel. Resolving module instances may nevertheless execute container
or constructor logic; assembly is not guaranteed to be free of side effects.

### Community middleware validation

The supplied middleware collection must be a sequentially indexed list of `MiddlewareDefinition` instances. Every
definition must have a `Community` origin, and identifiers must be unique within the supplied collection.

Invalid collections are rejected with `InvalidMiddlewareDefinitionException`. Built-in middleware composition remains
the responsibility of the factory. Community middleware executes in the supplied order, after the built-in middleware.

## Application lifecycle

The kernel remains the single source of truth for the application lifecycle. Application does not maintain an
independent lifecycle state.

```mermaid
stateDiagram-v2
    [*] --> Pending: Application assembled
    Pending --> Booted: Successful boot
    Pending --> Failed: Module startup failure
```

This diagram shows the principal lifecycle outcomes, rather than every internal transition of the kernel.

Calling `boot()` delegates directly to the kernel. Repeated explicit boot attempts and startup failures are subject to
the lifecycle restrictions defined by the kernel.

### Automatic booting

Automatic kernel booting is not performed directly by Application. When `KernelBootMiddleware` is included in the HTTP
pipeline, the kernel is booted before downstream request processing. An already booted kernel is not booted again by the
middleware.

## HTTP request processing

Application implements the PSR-15 `RequestHandlerInterface`. Incoming PSR-7 server requests are delegated directly to
the configured request handler. Application does not modify incoming requests or outgoing responses.

Middleware execution, routing, error handling, and request correlation remain the responsibility of the configured HTTP
infrastructure.

### Standard HTTP pipeline

ApplicationFactory assembles the following pipeline:

```mermaid
flowchart TD
    App[Application] --> Pipeline[HttpPipeline]
    Pipeline --> Outer[ErrorMiddleware - outer boundary]
    Outer --> ID[RequestIdMiddleware]
    ID --> Inner[ErrorMiddleware - inner boundary]
    Inner --> Boot[KernelBootMiddleware]
    Boot --> Community[Community middleware - optional]
    Community --> Handler[RouterRequestHandler]
    Handler --> Router[Router]
```

The diagram represents the downstream request path. Responses return through the middleware that delegated the request.
Community middleware may short-circuit the pipeline.

| Built-in identifier      | Responsibility                                                                                 |
|--------------------------|------------------------------------------------------------------------------------------------|
| `nomadrelay.error-outer` | Handle failures escaping the inner boundary or occurring during request identifier processing. |
| `nomadrelay.request-id`  | Assign a request identifier and propagate it to the response.                                  |
| `nomadrelay.error-inner` | Handle unexpected downstream failures with request correlation when available.                 |
| `nomadrelay.kernel-boot` | Boot the kernel before downstream processing when required.                                    |

### HTTP error boundaries

The outer boundary handles failures occurring during request identifier generation and propagation, as well as failures
escaping the inner boundary.

The inner boundary handles unexpected downstream failures while preserving request correlation when available.

```mermaid
sequenceDiagram
    participant A as Application
    participant O as Outer error boundary
    participant I as RequestIdMiddleware
    participant E as Inner error boundary
    participant D as Downstream handler
    A ->> O: handle(request)
    O ->> I: Delegate request
    I ->> E: Request with identifier
    E ->> D: Delegate request
    D -->> E: Unexpected exception
    Note over E: Report failure with request identifier
    E -->> I: HTTP 500 response
    I -->> O: Response with request identifier header
    O -->> A: HTTP 500 response
```

This sequence illustrates a downstream failure when error response creation and identifier propagation succeed. A
failure in request identifier processing may produce an error response without a request identifier. Persistent error
response factory failures may propagate to the caller.

A failure occurring before kernel boot does not trigger module initialization. An unexpected HTTP processing failure
does not change the lifecycle state of an already booted kernel. Application remains capable of processing subsequent
requests when the kernel remains operational.

Application itself does not enforce this middleware composition or provide its own error handling boundary. The standard
composition is provided by ApplicationFactory.

See [HTTP infrastructure](http.md) for middleware responsibilities, execution order, and error handling limitations.

## Dependency consistency

Application and KernelBootMiddleware must share the same kernel instance when used together. The kernel and router must
use the same resolved module instances when those modules participate in HTTP routing.

```mermaid
flowchart TD
    Loader[ModuleLoader] --> Modules[Shared resolved module instances]
    Kernel[Kernel] --> Loader
    Router[Router] --> Modules
    App[Application] --> Kernel
    App --> Pipeline[HttpPipeline]
    Pipeline --> Boot[KernelBootMiddleware]
    Boot --> Kernel
    Pipeline --> Handler[RouterRequestHandler]
    Handler --> Router
```

ApplicationFactory ensures this consistency for the standard assembly. When constructing Application manually, the
consuming project is responsible for maintaining the same guarantees.

## Execution boundaries

| Responsibility                                 | Owner                                |
|------------------------------------------------|--------------------------------------|
| Explicit boot and HTTP delegation              | Application                          |
| Standard kernel, router and pipeline assembly  | ApplicationFactory                   |
| Module lifecycle                               | Kernel and module loader             |
| Middleware execution and error handling        | HTTP infrastructure                  |
| Container construction and module registration | Consuming project                    |
| Reading HTTP requests from global variables    | Consuming project or runtime adapter |
| Emitting HTTP responses                        | Consuming project or runtime adapter |

Application does not read global variables, emit responses, construct the dependency injection container, register
modules, assemble the pipeline, configure middleware ordering, or convert unhandled exceptions into HTTP responses.

## Encapsulation

Application and ApplicationFactory are final readonly classes. Their dependencies are private and cannot be replaced
after construction.

The readonly declaration does not imply that the internal state of their dependencies is immutable.

## Limitations

- Automatic booting depends on the configured request handler.
- Dependency consistency and middleware ordering are not enforced by Application itself.
- Error handling depends on the configured HTTP infrastructure.
- Assembly failures are outside the HTTP error boundaries.
- Failed kernel instances cannot be recovered automatically.
- Previously completed side effects are not rolled back.
- Concurrent request processing is not guaranteed.
- Unhandled exceptions propagate to the caller.
- Community middleware validation is not a security sandbox and does not establish the trustworthiness of supplied code.

## Future infrastructure

Console assembly is provided independently by `ConsoleFactory`. See [Console architecture](console.md) for its public
API and validation boundaries. Built-in console commands and database migrations remain planned areas of the Core.
Their integration is not defined by ApplicationFactory.

The official Skeleton and custom consuming projects should remain free to choose their own bootstrap, configuration,
entry points, and frontend structure.
