# Architecture map

The application owns its entry points. Core connects module instances,
request handlers and console commands through explicit factories. The
[walkthrough](../getting-started.md) shows the smallest shared bootstrap.

The optional [application bridge](application-bridge.md) coordinates
environment resolution, module registration, application services
and runtime construction using existing Core components.

```mermaid
flowchart TD
    Host[Application bootstrap] --> Config[Application configuration]
    Config --> Container[PSR-11 container]
    Host --> Container
    Host --> Registry[Module registry]
    Container --> Factory[Application factory]
    Registry --> Factory
    Factory --> Loader[Resolved modules]
    Loader --> Kernel[Kernel]
    Loader --> Router[Router]
    Factory --> Collection[Controller route collection]
    Collection --> Provider[Controller route provider]
    Provider --> Discovery[Controller discovery]
    Provider --> Resolver[Controller resolver]
    Resolver --> Container
    Provider --> Reader[Attribute route reader]
    Router --> Collection
    Factory --> Pipeline[HTTP pipeline]
    Pipeline --> Kernel
    Pipeline --> Router
    Container --> Commands[Application commands]
    Commands --> Console[Console factory]
```

See [public API and extension points](../public-api.md) to choose a contract
for application code and review compatibility before upgrading.

## Follow a request

1. The [container](container.md) combines Core defaults and application definitions.
2. The [registry](modules.md) selects enabled definitions in registration order.
3. The [application factory](application.md) resolves module objects and assembles the kernel and HTTP pipeline.
4. [Middleware](http.md) assigns a request ID and boots the kernel before application middleware runs.
5. The [router](routing.md) collects application routes, active module
   routes and automatically discovered controller routes.
6. [Controller discovery](controller-discovery.md) resolves eligible
   controllers through the application container when required.
7. The router matches the request and invokes the corresponding
   Symfony HttpFoundation handler. The HTTP bridge returns a PSR-7
   response.

## Independent tools

[Application diagnostics](diagnostics.md) explains how to share the HTTP
router with a check and interpret the results.

[Route diagnostics](route-diagnostics.md) reports conflicting registrations
and their origins before a request reaches a handler.

[Console assembly](console.md) accepts commands directly or through a
loader. [File generation](generator.md) also works outside the console.
[Strict date parsing](datetime.md) needs only a value, format and timezone.

## Ownership

| Core supplies | Application decides |
| --- | --- |
| Default PHP-DI assembly and PSR-11 integration | Service definitions, configuration sources and overrides |
| Module contracts, validation and lifecycle | Module classes, registration order and activation |
| PSR-15 pipeline and routing | HTTP entry point, request creation, response emission and routes |
| Controller discovery and dependency resolution | Module opt-in, controller implementations and route declarations |
| Console factory and generator | Executable scripts, commands, namespaces and destination paths |
| Constructor injection for application services | [Storage, migrations and mapping](persistence.md) |
| [Typed application configuration](configuration.md), defaults and validation | Environment sources, application-specific settings and overrides |

The planned Skeleton would supply defaults for the application column and
register selected Toolkit commands. Core has no dependency on either project.
The [ecosystem guide](../ecosystem.md) describes the proposed production setup.

See the [documentation index](../README.md)
for developer guides and contributor resources.
