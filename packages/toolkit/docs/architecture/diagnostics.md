# Run application diagnostics

Use `DiagnosticRunner` to run checks in a chosen order and collect their
results in an immutable `DiagnosticReport`. The application selects the
checks, decides who may run them and controls how results are displayed.

For command registration and exit codes, see [diagnostic:run](../commands/diagnostic-run.md).

## Inspect routes and a custom service

Use a monorepo checkout that includes Toolkit diagnostics and Core
`v0.1.0-alpha.5` or a compatible later release. Run `composer install:toolkit`
from the repository root. Save this example as `packages/toolkit/check-diagnostics.php`
and run `php packages/toolkit/check-diagnostics.php`.

```php
<?php

declare(strict_types=1);

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Contracts\Diagnostic\DiagnosticInterface;
use NomadRelay\Diagnostic\DiagnosticResult;
use NomadRelay\Diagnostic\DiagnosticSeverity;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

require __DIR__ . '/vendor/autoload.php';

/** Reports stale weather data without contacting a remote service. */
final readonly class WeatherCacheDiagnostic implements DiagnosticInterface
{
    /** Receives the cache state from the application. */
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

$container = new ContainerFactory()->create();
$factory = $container->get(ApplicationFactory::class);
$handler = static fn (Request $request): Response => new Response();

$runtime = $factory->createRuntime(
    registry: new ModuleRegistry(),
    applicationRoutes: [
        new RouteDefinition('weather.show', '/weather', ['GET'], $handler),
        new RouteDefinition('weather.check', '/weather', ['HEAD'], $handler),
    ],
);
$runtime->application->boot();

$runner = new DiagnosticRunner();
$report = $runner->run([
    new WeatherCacheDiagnostic(expired: true),
    new RouteConflictDiagnostic($runtime->router),
]);

foreach ($report as $result) {
    printf("%s %s\n", $result->severity->value, $result->code);
}

$errors = $report->filterBySeverity(DiagnosticSeverity::Error);
printf("Errors: %d of %d\n", count($errors), count($report));
```

GET also accepts HEAD. The two routes overlap, so the script prints

```text
warning weather.cache.expired
error route.method_overlap
Errors: 1 of 2
```

Change HEAD to POST and run again. The route check now reports
`success route.conflicts.none` and the warning remains. With `expired: false`,
the cache check emits nothing. An empty report means no results were emitted.
Only an explicit success records a positive finding.

For a real inspection, reuse the runtime that serves the application. Creating
a second runtime can inspect a different set of routes. Core can resolve
controllers during inspection without invoking the route handlers.

## Read a report

| Operation | Behavior |
| --- | --- |
| `isEmpty()` and `count($report)` | Check for results and count every occurrence, including duplicates. |
| `foreach ($report as $result)` | Read results repeatedly in collection order. |
| `hasSeverity($severity)` | Match one exact `DiagnosticSeverity` case. |
| `hasErrors()` and `hasWarnings()` | Check each severity independently. |
| `filterBySeverity($severity)` | Return a new report with the matching instances in their original order, indexed from zero. |

`run()` accepts an iterable of Core `DiagnosticInterface` implementations.
Each `inspect()` may return an array or yield results. The runner consumes
each iterable once and stores the complete list in memory. Input keys are
discarded. Filtering never runs the checks again.

When constructing `NomadRelay\Toolkit\Diagnostic\DiagnosticReport` directly,
pass a zero-based sequential list of `DiagnosticResult` objects. Invalid
keys raise `InvalidDiagnosticResultCollectionException` before individual
values are checked. Invalid elements raise `InvalidDiagnosticResultException`.
Both exceptions live in `NomadRelay\Toolkit\Exception\Diagnostic` and extend
`InvalidArgumentException`. The report detaches external PHP references
while retaining the original result objects.

## Handle failures and sensitive information

An error result allows later checks to run. A thrown exception or PHP error
stops execution and propagates to the caller. No partial report is returned.
Handle failures around `run()` and treat an interrupted inspection as incomplete.

Core route messages are generic. Custom results, exceptions and traces can
contain private information. Restrict access to detailed reports and select
the fields suitable for each audience before displaying or logging them.

[Core route diagnostics](https://github.com/Lakamark/nomad-relay-core/blob/v0.1.0-alpha.5/docs/architecture/route-diagnostics.md)
· [Test with fake diagnostics](../testing/fake-diagnostics.md)
