# NomadRelay Core Architecture

[Documentation overview](../README.md) · [Project overview](../../README.md)

## Overview

NomadRelay Core provides the foundations required to build modular PHP applications without imposing a specific project
structure, frontend, or dependency injection container implementation.

The official NomadRelay Skeleton is one consumer of the Core. Developers may also build their own applications using its
public PHP API.

## Architectural overview

```mermaid
flowchart TD
    Official[Official NomadRelay Skeleton] --> Factory
    Custom[Custom application] --> Factory
    Official --> ConsoleFactory
    Custom --> ConsoleFactory

    subgraph Core[NomadRelay Core]
        ConsoleFactory --> Console[Symfony Console Application]
        Console --> Validator[ValidatingCommandLoader - optional]
        Factory[ApplicationFactory] --> Application
        Factory --> Loader[ModuleLoader]
        Factory --> Router
        Factory --> Pipeline[HttpPipeline]
        Application --> Kernel
        Application --> Pipeline
        Kernel --> Loader
        Loader --> Modules[Module instances]
        Router --> Modules
        Pipeline --> Handler[RouterRequestHandler]
        Handler --> Router
    end
```

## Architecture documents

### Application

[Read the application architecture documentation](application.md)

Covers application assembly, kernel lifecycle, dependency consistency, public entry points, and the relationship between
the Core and consuming applications.

### HTTP infrastructure

[Read the HTTP infrastructure documentation](http.md)

Covers PSR-7 and PSR-15 interoperability, middleware execution, single-use delegation, request correlation, error
boundaries, and standard pipeline composition.

### Routing

[Read the routing documentation](routing.md)

Covers route collection, route definitions, conflict detection, and request dispatching.

### Console

[Read the console architecture documentation](console.md)

Covers console assembly, direct commands, lazy loading, PSR-11 interoperability, and validation boundaries.

## Architectural principles

- Independence from the official Skeleton.
- Explicit dependency injection.
- Clear component responsibilities.
- Composition over unnecessary inheritance.
- Interoperability through established PHP standards.
- Controlled extension mechanisms.
- Minimal abstractions.
- Testable and predictable behavior.

## Implemented infrastructure

| Component                | Status      |
|--------------------------|-------------|
| Application              | Implemented |
| ApplicationFactory       | Implemented |
| Kernel                   | Implemented |
| Module system            | Implemented |
| Routing                  | Implemented |
| HTTP message bridge      | Implemented |
| HTTP middleware pipeline | Implemented |
| Request correlation      | Implemented |
| HTTP error boundaries    | Implemented |
| ConsoleFactory           | Implemented |
| ValidatingCommandLoader  | Implemented |

## Future infrastructure

Built-in console commands, module scaffolding, and database migration infrastructure are planned areas of development.

Their public APIs, extension contracts, and integration mechanisms will be documented as their implementations evolve.

## Related documentation

- [Testing infrastructure](../testing.md)
- [Documentation overview](../README.md)
- [Project overview](../../README.md)
