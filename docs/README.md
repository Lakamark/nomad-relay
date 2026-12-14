# NomadRelay Core Documentation

Welcome to the NomadRelay Core documentation.

NomadRelay Core provides reusable PHP infrastructure for building lightweight, modular applications. It can be used
independently of the official NomadRelay Skeleton.

## Documentation overview

```mermaid
flowchart TD
    Docs[Documentation] --> Architecture[Architecture]
    Docs --> Testing[Testing]
    Architecture --> Application[Application]
    Architecture --> HTTP[HTTP infrastructure]
    Architecture --> Routing[Routing]
    Architecture --> Console[Console]
```

## Architecture

Explore the internal design, responsibilities, execution boundaries, and extension mechanisms of NomadRelay Core.

| Document                                                | Description                                                             |
|---------------------------------------------------------|-------------------------------------------------------------------------|
| [Architecture overview](architecture/README.md)         | Overview of the Core architecture.                                      |
| [Application architecture](architecture/application.md) | Application assembly, dependency consistency, and lifecycle management. |
| [HTTP infrastructure](architecture/http.md)             | PSR-15 middleware, request processing, delegation, and error handling.  |
| [Routing](architecture/routing.md)                      | Route collection, validation, and request dispatching.                  |
| [Console architecture](architecture/console.md)         | Console assembly, lazy loading, and validation boundaries.              |

## Development and testing

| Document                             | Description                                                           |
|--------------------------------------|-----------------------------------------------------------------------|
| [Testing infrastructure](testing.md) | Shared test tools, fixtures, assertions, and development conventions. |

## Documentation status

NomadRelay Core is under active development. Its architecture and public contracts may evolve as new capabilities are
introduced.

The documentation describes implemented functionality and explicitly identifies planned features where applicable.

---

[Back to project overview](../README.md)
