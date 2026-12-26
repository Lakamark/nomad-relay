# Run diagnostics from the console

`diagnostic:run` runs the checks registered by the application, in order.
Each row shows the severity, code and message of one result. Repeated
results stay visible. Use the exit status to decide whether a job should fail.

## Register the command

From the monorepo root, run `composer install:toolkit`. Save this example as
`packages/toolkit/check-console.php`. It uses Core `v0.1.0-alpha.5` or a
compatible later release and a Toolkit checkout that includes this command.

```php
<?php

declare(strict_types=1);

use NomadRelay\Application\ApplicationFactory;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Container\ContainerFactory;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\Diagnostic\RouteConflictDiagnostic;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Toolkit\Console\Command\BuiltIn\DiagnosticRunCommand;
use NomadRelay\Toolkit\Diagnostic\DiagnosticRunner;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

require __DIR__ . '/vendor/autoload.php';

$factory = new ContainerFactory()->create()->get(ApplicationFactory::class);
$handler = static fn (Request $request): Response => new Response();
$runtime = $factory->createRuntime(
    registry: new ModuleRegistry(),
    applicationRoutes: [
        new RouteDefinition('weather.show', '/weather', ['GET'], $handler),
        new RouteDefinition('weather.check', '/weather', ['HEAD'], $handler),
    ],
);
$runtime->application->boot();

$command = new DiagnosticRunCommand(
    runner: new DiagnosticRunner(),
    diagnostics: [new RouteConflictDiagnostic($runtime->router)],
);

$console = new ConsoleFactory()->create(
    name: 'NomadRelay',
    version: 'example',
    commands: [$command],
);
$console->setAutoExit(false);
exit($console->run());
```

In an existing application, register the command alongside your other
commands. Use the router from the runtime that serves HTTP requests.
Add your own [diagnostics](../architecture/diagnostics.md) to the same
collection. Use a repeatable iterable if you run the same command instance
more than once. A generator can be consumed only once.

## Check the result

```sh
php packages/toolkit/check-console.php list
php packages/toolkit/check-console.php diagnostic:run --help
php packages/toolkit/check-console.php diagnostic:run --no-ansi
```

Listing commands and requesting help do not run inspections. The last
command exits with `1` because GET also accepts HEAD.

| Severity | Code | Message |
| --- | --- | --- |
| ERROR | route.method_overlap | Overlapping route methods detected. |

Change HEAD to POST and rerun the last command. Expect
`SUCCESS`, `route.conflicts.none` and exit status `0`.
In PowerShell, read `$LASTEXITCODE` immediately after running PHP.

## Exit status

| Outcome | Output | Exit status |
| --- | --- | --- |
| No checks registered | No diagnostics registered. | 0 |
| Checks ran and emitted nothing | No diagnostic results. | 0 |
| Only success, info or warning results | Complete report | 0 |
| At least one error result | Complete report, including later checks | 1 |
| Inspection throws | Diagnostic execution failed. | 1 |

A zero exit status alone does not prove that any checks ran. If inspection
throws, the runner stops and the command discards the partial report.

## What appears in the terminal

The command displays Symfony formatting tags in messages literally,
removes supported ANSI and OSC sequences and replaces runs of embedded
control characters with a space. Invalid UTF-8 produces an empty message
cell. Formatting leaves the original result unchanged.

The Core route check uses generic messages. Even with `-vvv`, the command
does not print the caught exception or its trace. Custom checks can still
expose secrets through messages or direct output. Register trusted checks,
restrict access to the console and keep secrets out of diagnostic output.

[Command reference](README.md) · [Test with fake diagnostics](../testing/fake-diagnostics.md)
