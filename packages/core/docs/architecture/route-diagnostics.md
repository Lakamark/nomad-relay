# Diagnose route conflicts

Use `Router::diagnoseRoutes()` to find conflicting registrations before
serving requests. It returns an empty list when the configured rules find
no conflicts. It does not invoke route handlers, but it can load controllers
and resolve their dependencies.

This feature is under development. The example requires a checkout that
includes route diagnostics. The published Core v0.1.0-alpha.4 predates it.

For a severity, code and generic message per violation, see
[Application diagnostics](diagnostics.md).

## Reproduce a conflict

From the monorepo root, run `composer install:core`. Save this example as
`packages/core/check-routes.php` and run `php packages/core/check-routes.php`.

```php
<?php

declare(strict_types=1);

use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\Router;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

require __DIR__ . '/vendor/autoload.php';

$handler = static fn (Request $request): Response => new Response();

$router = new Router(
    modules: [],
    applicationRoutes: [
        new RouteDefinition('stations.show', '/stations/{id}', ['GET'], $handler),
        new RouteDefinition('stations.info', '/stations/{slug}', ['HEAD'], $handler),
    ],
);

foreach ($router->diagnoseRoutes() as $conflict) {
    printf(
        "%s  %s  %s\n",
        $conflict->type->value,
        $conflict->first->name,
        $conflict->second->name,
    );
}
```

Expected output

```text
route.method_overlap  stations.show  stations.info
```

GET also accepts HEAD, and changing a simple placeholder name does not
distinguish the two paths. Change the second path to `/stations/{slug}/info`
and run the script again. There should be no output.

## Choose an inspection method

| Entry point | Behavior |
| --- | --- |
| `Router::diagnoseRoutes()` | Collects conflicts across application routes, active modules and additional controller routes in registration order. |
| `RouteConflictDetector::detect()` | Inspects an iterable of definitions, registrations or both. Use it for an isolated set of routes. |
| `Router::routes()` | Validates all names before checking methods. Throws on the first violation in that order. |

The detector is in `NomadRelay\Routing\Diagnostic`. Pass the definitions
directly to its `detect()` method. Calling `routes()` first can throw before
the detector runs. The same validation applies to `handle()`, `generateUri()`
and the existing `route:list` command.

Collection errors, including a controller that cannot be resolved, still
propagate. A failed inspection is different from an empty report.

## Read the results

Each `RouteConflict` contains the original `first` and `second` definitions.
Use `RouteConflictType` to distinguish the two rules.

| Case | Code | What to check |
| --- | --- | --- |
| `DuplicateName` | `route.duplicate_name` | Give each route a unique name, even when paths or methods differ. |
| `MethodOverlap` | `route.method_overlap` | Check equivalent paths for a shared method. An empty method list accepts every method. |

Both rules can apply to the same pair. Three GET routes with distinct names
on one path produce three pairs. Large groups can produce a quadratic number
of results, so run a full inspection deliberately. The comparison normalizes
simple placeholder names. It does not establish that arbitrary route
patterns are disjoint.

## Trace a registration

Read `firstOrigin` and `secondOrigin` independently. Either can be null.
An origin describes one registration, so the same definition can appear
twice with different origins.

| Source | Metadata available by default |
| --- | --- |
| Application | `RouteOriginType::Application` |
| Module providing ordinary definitions | `RouteOriginType::Module` and `moduleClass` |
| Automatically discovered controller | `RouteOriginType::Controller`, `moduleClass`, `controllerClass` and PHP `method` |
| Standalone definition or ordinary additional provider | No origin |

For controller routes, `method` identifies the PHP handler. Read the
definition's `methods` for the HTTP verbs. Core reuses successfully cached
controller definitions in either access order. Repeated inspections may
create fresh origin objects.

## Supply metadata from a Community module

A module can implement
[`RouteRegistrationsProviderInterface`](../../src/Contracts/Routing/RouteRegistrationsProviderInterface.php)
alongside `ModuleInterface`. The optional interface extends
`RoutesProviderInterface`. Keep `routes()` repeatable and return the same
routes in the same order from `registrations()`. For example, a module
that stores a list of registrations can expose both views as follows.

```php
/** @return iterable<\NomadRelay\Routing\RouteDefinition> */
public function routes(): iterable
{
    foreach ($this->entries as $entry) {
        yield $entry->definition;
    }
}

/** @return iterable<\NomadRelay\Routing\RouteRegistration> */
public function registrations(): iterable
{
    yield from $this->entries;
}
```

Build each entry with `new RouteRegistration($definition, $origin)`.
Both classes `RouteRegistration` and `RouteOrigin` live in
`NomadRelay\Routing`. Choose `RouteOrigin::application()`,
`RouteOrigin::module($moduleClass)` or
`RouteOrigin::controller($moduleClass, $controllerClass, $method)`.

The router uses the enriched view during diagnostics only. It trusts the
provider to keep the two views consistent. Avoid manually registering
routes already supplied by [controller discovery](controller-discovery.md).

## Keep diagnostics private

A report can contain internal paths, class names and handler references.
Choose the fields to display in an authorized console or development tool.
Keep access control and environment policy in the host application.
Do not serialize the report directly into a public response.

When a routing exception reaches the default Core error middleware, the
middleware reports the exception to the logger and returns HTTP 500 with
`{"error":"Internal server error"}`. Calling the router directly bypasses
that middleware.

[Routing](routing.md) · [Public API](../public-api.md)
