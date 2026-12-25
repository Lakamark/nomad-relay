# Define and match routes

Use `RouteDefinition` for application-level routes. For module-owned routes,
extend `AbstractHttpModule` and annotate public handlers. Both approaches
receive a Symfony HttpFoundation `Request` and return a `Response`.
The [HTTP bridge](http.md) converts messages at the PSR-15 boundary.

## Read a path parameter

Add this method to the [greeting module](../getting-started.md). The
existing imports cover the attribute and HTTP types.

```php
#[Route('app.greeting.show', '/api/greeting/{name}', ['GET'])]
public function show(Request $request): Response
{
    $name = $request->attributes->getString('name');

    return new Response(
        $this->greeting->greet($name),
        200,
        ['Content-Type' => 'text/plain; charset=UTF-8'],
    );
}
```

A GET request to `/api/greeting/Lily` now reaches `show()`. Matched path
parameters live in the request attributes. Read query parameters from
`$request->query`. Validate input according to your application rules.

## Define a route outside a module

```php
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Router;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

$route = new RouteDefinition(
    name: 'app.station',
    path: '/stations/{id}',
    methods: ['GET'],
    handler: static fn (Request $request): Response => new Response(
        $request->attributes->getString('id'),
        200,
        ['Content-Type' => 'text/plain'],
    ),
);

$router = new Router(modules: [], applicationRoutes: [$route]);
$path = $router->generateUri('app.station', ['id' => 42, 'unit' => 'C']);
// /stations/42?unit=C
```

Use `$factory->create($registry, applicationRoutes: [$route])` to include
the route in the HTTP pipeline. The standalone router above illustrates
path generation without an active request. Missing route names or required
parameters raise Symfony routing exceptions.

## Discover controllers automatically

HTTP modules can delegate route handling to separate controller
classes through the `DiscoverControllers` attribute.

```php
use NomadRelay\Attribute\Routing\DiscoverControllers;
use NomadRelay\Modules\AbstractHttpModule;

#[DiscoverControllers]
final class WeatherModule extends AbstractHttpModule
{
}
```

Core discovers eligible controllers in the module's `Controller`
directory and resolves their dependencies through the PSR-11 container.

Controller discovery is optional. Existing modules can continue
declaring routes directly or through explicit route definitions.

See [Discover HTTP controllers](controller-discovery.md) for a complete
example, directory conventions and discovery rules.

## Handler and discovery rules

`AttributeRouteReader` binds each handler to its module or controller
instance. Declare a public, non-static method with exactly one
non-nullable `Request` parameter passed by value and a non-nullable
`Response` return type or subclass.

Variadic, reference, union and intersection signatures are unsupported.
An invalid signature raises `InvalidRouteHandlerException` when the
definitions are consumed.

Inherited public methods retain their attributes. An override supplies its
own attributes. An undecorated override drops the inherited route.
Avoid depending on reflection order for overlapping patterns.

## Matching and conflicts

The router collects route definitions in the following order.

1. Application-level routes.
2. Routes declared by active modules in registration order.
3. Routes discovered from opted-in modules in registration order.

Discovered controllers are processed in deterministic order within
each module.

The router collects and validates the combined route definitions
on each call to `routes()`, `handle()` or `generateUri()`.

Successfully collected controller routes are retained in memory
for the lifetime of their collection. Application and module route
providers should remain repeatable.

All route sources share the same validation rules. A route declared
manually and discovered automatically can produce a duplicate route
name or a method conflict.

| Condition | Outcome |
| --- | --- |
| Unknown path | HTTP 404 with `{"error":"Not found"}` |
| Known path, unsupported method | HTTP 405 with an `Allow` header |
| Duplicate route name | `DuplicateRouteNameException` |
| Equivalent path and overlapping methods | `ConflictingRouteException` |

Methods are uppercased. An empty list matches any method. GET also covers
HEAD. Two GET definitions for `/stations/{id}` and `/stations/{slug}` conflict
because the validator ignores simple placeholder names. It does not prove
that every pair of distinct patterns is disjoint.

## Inspect conflicts before dispatch

Use `Router::diagnoseRoutes()` to inspect all conflicting pairs and their
available origins. The normal validation order remains unchanged after
inspection. See [Diagnose route conflicts](route-diagnostics.md) for an
example and the optional Community provider contract.

[Inspect routes from the console](console.md) · [Register modules](modules.md)
