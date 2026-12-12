# Routing Architecture

## Performance and Future Optimizations

The Router currently collects and validates route definitions on every call to `routes()`, `handle()`, or
`generateUri()`.

The Symfony route collection is rebuilt whenever request matching or URI generation is required.

This behavior is intentional during the initial development of NomadRelay Core.

### Current Decision

- Keep the Router immutable (`final readonly`).
- Avoid premature caching and optimization.
- Preserve a predictable module route collection process.
- Prioritize correctness, maintainability, and simplicity.

### Future Performance Testing

Before introducing any optimization, establish a reproducible performance baseline.

- [ ] Benchmark route collection and validation.
- [ ] Benchmark Symfony route collection construction.
- [ ] Benchmark HTTP request matching.
- [ ] Benchmark URI generation.
- [ ] Measure repeated calls within the same application lifecycle.
- [ ] Measure execution time and memory consumption.
- [ ] Evaluate performance with 10, 100, 1,000, and 10,000 routes.
- [ ] Compare the current implementation against a cached route collection.
- [ ] Evaluate the impact of caching on the module lifecycle.
- [ ] Verify that optimizations preserve existing routing behavior.

### Optimization Criteria

Caching or other optimizations should only be introduced when measurements demonstrate a meaningful performance
improvement.

Any optimization must preserve route ordering, validation rules, HTTP behavior, and URI generation.

**Status:** Deferred until the application lifecycle is established and representative performance measurements are
available.

## Attribute-based routing

NomadRelay supports HTTP route discovery through the `#[Route]` method attribute.

The `AttributeRouteReader` discovers annotated methods, validates their signatures, and converts them into
`RouteDefinition` instances. Each handler is bound to the supplied object instance.

### Route declaration

```php
#[Route('example.status', '/api/status', ['GET'])]
public function status(Request $request): Response
{
    return new JsonResponse(['status' => 'ok']);
}
```

### Handler requirements

An attributed route handler must:

- Be a public, non-static method.
- Declare exactly one parameter of type `Request`.
- Accept a non-nullable request parameter.
- Not accept the request by reference or as a variadic parameter.
- Declare a non-nullable return type of `Response` or one of its subclasses.

Untyped parameters, untyped return values, union types, and intersection types are not supported.

Invalid handler signatures result in an `InvalidRouteHandlerException` when the route definitions are consumed.

### Inheritance

Route discovery follows PHP's native method inheritance behavior.

- Inherited public methods retain their route attributes.
- Overridden methods without a route attribute are not registered as routes.
- Overridden methods with a new route attribute use the new declaration.

Route attributes are not automatically merged with declarations from parent classes.

### Discovery order

Route definitions are yielded in the order returned by PHP Reflection.

NomadRelay does not currently guarantee a specific discovery order for attributed routes. Developers should avoid
overlapping route patterns that depend on a particular registration order.

Explicit route priorities may be introduced in the future if a concrete requirement arises.

### Validation responsibilities

The `AttributeRouteReader` validates handler signatures.

Route name uniqueness and HTTP method conflicts are validated separately by the routing layer.

This separation keeps attribute discovery independent of route collection validation and HTTP request matching.

## HTTP modules

The `AbstractHttpModule` class provides a convenient foundation for modules exposing HTTP routes.

It implements both `ModuleInterface` and `RoutesProviderInterface`, allowing HTTP modules to participate in the module
lifecycle and provide route definitions to the routing system.

### Example

```php
use NomadRelay\Attribute\Routing\Route;
use NomadRelay\Modules\AbstractHttpModule;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

final class StatusModule extends AbstractHttpModule
{
    #[Route('example.status', '/api/status', ['GET'])]
    public function status(Request $request): JsonResponse
    {
        return new JsonResponse(['status' => 'ok']);
    }
}
```

### Module lifecycle

The default `load()` implementation performs no initialization.

Subclasses may override this method when module-specific initialization is required.

### Route discovery

The `routes()` method delegates route discovery and handler validation to `AttributeRouteReader`.

Handlers are bound to the current module instance, allowing access to module properties and constructor-injected
dependencies.

Modules without attributed methods provide an empty collection of route definitions.

Invalid handler signatures propagate an `InvalidRouteHandlerException` when the route definitions are consumed.

### Design considerations

Extending `AbstractHttpModule` is optional. Developers may implement the module and routing contracts directly.

The class does not introduce additional lifecycle management, route caching, or dependency resolution.
