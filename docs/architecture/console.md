# Assemble the console

`NomadRelay\Console\ConsoleFactory` creates a Symfony Console application.
The host names it, supplies commands and calls `run()`. Core does not boot
the HTTP kernel when assembling the console.

## Inspect the same modules and routes

The [walkthrough](../getting-started.md) registers a custom `app:greet`
command. To inspect its companion HTTP module, save the following as
`bin/inspect.php` in that project.

```php
<?php

declare(strict_types=1);

use App\Modules\GreetingModule;
use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Modules\ModuleDefinition;
use NomadRelay\Modules\ModuleLoaderFactory;
use NomadRelay\Modules\ModuleOrigin;
use NomadRelay\Modules\ModuleRegistry;
use NomadRelay\Routing\Router;

$container = require dirname(__DIR__) . '/bootstrap/container.php';
$registry = ModuleRegistry::fromDefinitions(
    definitions: [
        new ModuleDefinition('app.greeting', GreetingModule::class, ModuleOrigin::Community),
    ],
    enabledModuleIds: ['app.greeting'],
);

$loader = $container->get(ModuleLoaderFactory::class)->create($registry);
$router = new Router(modules: $loader->modules());

$console = $container->get(ConsoleFactory::class)->create(
    name: 'Dashboard',
    version: '0.1.0',
    commands: [
        new ModuleListCommand($registry),
        new RouteListCommand($router),
    ],
);

$console->setAutoExit(false);
exit($console->run());
```

Run `php bin/inspect.php module:list` and `php bin/inspect.php route:list`.
Expect the enabled `app.greeting` module and the GET route for
`/api/greeting`. For a larger project, share the registry construction
and application route list between entry points. Pass any application
routes to the router as its second argument.

| Command | Required input | Behavior |
| --- | --- | --- |
| `module:list` | `ModuleRegistry` | Shows registered IDs, origins and enabled state in registration order |
| `route:list` | `Router` | Collects and validates routes, then displays names, methods and paths |
| `make:module` | `ModuleGenerator`, destination and namespace | [Creates a module file](generator.md) |

These commands require explicit registration. Empty listings succeed.
Module status describes configuration. The listing command itself does
not instantiate modules. The example resolves them up front because
`route:list` needs a router. Route listing shows declared methods, with
`ANY` for an empty list. GET also accepts HEAD during matching.

## Load a command on demand

Use Symfony's `ContainerCommandLoader` when creating all commands up front
would resolve unnecessary services. In `bin/console.php` from the walkthrough,
replace the direct command registration with the following block.

```php
$loader = new Symfony\Component\Console\CommandLoader\ContainerCommandLoader(
    $container,
    ['app:greet' => App\Command\GreetingCommand::class],
);

$console = $container->get(ConsoleFactory::class)->create(
    name: 'Dashboard',
    version: '0.1.0',
    commandLoader: $loader,
);
```

Keep the existing `setAutoExit(false)` and `exit($console->run())` calls.
Listing commands or requesting help may trigger resolution. Register each
command through one path. Declare all primary names and aliases in the
loader mapping and point aliases at the same service.

```mermaid
sequenceDiagram
    participant Factory as ConsoleFactory
    participant App as Symfony Console
    participant Guard as ValidatingCommandLoader
    participant Loader as Supplied loader
    Factory->>Loader: getNames()
    Loader-->>Factory: Declared names and aliases
    Factory->>Factory: Check declarations for collisions
    Factory->>App: Install the validating loader
    App->>Guard: get(name) on demand
    Guard->>Loader: get(name)
    Loader-->>Guard: Command instance
    Guard->>Guard: Validate and reserve names and aliases
    Guard-->>App: Validated command
```

## Validation and lifecycle

- `commands` must be a sequential list of Symfony `Command` objects.
  Names and aliases must be valid and unique, including collisions with
  native Symfony commands.
- During assembly the factory checks loader declarations through
  `getNames()`. During lookup its validating wrapper checks that the
  returned command owns the requested name and declares only advertised
  names and aliases.
- `InvalidCommandDefinitionException` identifies invalid metadata.
  `DuplicateCommandNameException` identifies detected collisions.
  The wrapper reserves resolved names by primary name after validation.
- Loader declarations alone cannot establish which command owns an alias.
  Avoid overlapping mappings. A disabled deferred command can retain a
  reservation. Commands added directly to Symfony after assembly bypass
  the factory checks.

Symfony handles command execution and exit codes. The host controls the
process lifetime. See [testing](../testing.md) for console checks.
