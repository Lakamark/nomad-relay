# Run and write application diagnostics

These APIs are available starting with Core `v0.1.0-alpha.5`.
From the monorepo root, run `composer install:core`. Save the example below as
`packages/core/check-runtime.php` and run `php packages/core/check-runtime.php`.

## Inspect the router used by HTTP requests

```php
<?php

declare(strict_types=1);

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Routing\RouteDefinition;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

require __DIR__ . '/vendor/autoload.php';

$container = new ContainerFactory()->create();
$factory = $container->get(ApplicationFactory::class);
$handler = static fn (Request $request): Response => new Response('Ready');

$runtime = $factory->createRuntime(
    registry: new ModuleRegistry(),
    applicationRoutes: [
        new RouteDefinition('status.show', '/status', ['GET'], $handler),
        new RouteDefinition('status.check', '/status', ['HEAD'], $handler),
    ],
);

$runtime->application->boot();
$diagnostic = new RouteConflictDiagnostic($runtime->router);

foreach ($diagnostic->inspect() as $result) {
    printf("%s %s %s\n", $result->severity->value, $result->code, $result->message);
}
```

GET also accepts HEAD. Expect one error.

```text
error route.method_overlap Overlapping route methods detected.
```

Change HEAD to POST and run the script again. Expect
`success route.conflicts.none No route conflicts detected.` An empty
router also passes this check. Reuse the first name on the second route
to trigger `route.duplicate_name`. If both rules fail, the pair produces
two errors.

Use the registry, routes and middleware of the application you want to
inspect. Each factory call creates a new router. Reusing a container can
share stateful services and modules between runtimes. Use separate
containers when those instances must be independent.

## Write a check

```php
use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;

/** Checks whether the weather cache needs a refresh. */
final readonly class WeatherCacheDiagnostic implements DiagnosticInterface
{
    /** Receives the cache state from the host application. */
    public function __construct(private bool $expired)
    {
    }

    /** @return iterable<DiagnosticResult> */
    public function inspect(): iterable
    {
        if ($this->expired) {
            yield DiagnosticResult::warning('weather.cache.expired', 'Weather cache has expired.');
        }
    }
}
```

A check can return an array or yield results. No results means the check
reported nothing. Only an explicit success indicates a positive finding.

Use `success()`, `info()`, `warning()` or `error()` on `DiagnosticResult`.
Each factory takes a code and a message. Codes contain at least two
dot-separated segments. Each starts with a lowercase ASCII letter and
continues with lowercase ASCII letters, digits, underscores or hyphens.
Messages must remain nonempty after PHP's default `trim()` check. The
original message is preserved.

## Handle failures and control access

Iterate inside the caller's error handling boundary. The route check
collects conflicts on first iteration and can resolve controllers.
Collection exceptions propagate. Treat an interrupted inspection as
incomplete. Route handlers are not executed by the check.

For authorized debugging, use [structured route diagnostics](route-diagnostics.md)
to inspect registration origins. The built-in check emits generic messages.
Custom messages and exceptions may contain sensitive details. The host
application controls who can run checks and which fields it displays.
