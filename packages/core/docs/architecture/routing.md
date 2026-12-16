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

## Handler and discovery rules

`AttributeRouteReader` binds each handler to its module instance. Declare a
public, non-static method with exactly one non-nullable `Request` parameter
passed by value and a non-nullable `Response` return type or subclass.
Variadic, reference, union and intersection signatures are unsupported.
An invalid signature raises `InvalidRouteHandlerException` when the
definitions are consumed.

Inherited public methods retain their attributes. An override supplies its
own attributes. An undecorated override drops the inherited route.
Avoid depending on reflection order for overlapping patterns.

## Matching and conflicts

The router collects application routes first, then providers in module
registration order. It collects and validates definitions on each call to
`routes()`, `handle()` or `generateUri()`. Keep route providers repeatable.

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

[Inspect routes from the console](console.md) · [Register modules](modules.md)
