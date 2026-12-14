# Console architecture

## Overview

NomadRelay Core provides reusable console infrastructure based on Symfony Console.
The official NomadRelay Skeleton and custom consuming applications can assemble
console applications through the public PHP API without requiring a particular
project structure or dependency injection container implementation.

Console assembly is independent of HTTP infrastructure and kernel booting.
The consuming application remains responsible for its console entry point,
configuration, dependencies, and command selection.

## Architecture

```mermaid
flowchart TD
    Consumer[Consuming application] --> Factory[ConsoleFactory]
    Factory --> App[Symfony Console Application]
    Factory --> Validator[ValidatingCommandLoader]
    App --> Validator
    Validator --> Loader[CommandLoaderInterface]
    Loader --> Factories[FactoryCommandLoader]
    Loader --> Container[ContainerCommandLoader]
    Container --> PSR[PSR-11 container]
```

| Component                 | Responsibility                                                           |
|---------------------------|--------------------------------------------------------------------------|
| `ConsoleFactory`          | Assemble the application and validate initial command declarations.      |
| Symfony `Application`     | Register commands, resolve commands, and manage execution.               |
| `ValidatingCommandLoader` | Validate resolved command metadata before returning commands to Symfony. |
| `CommandLoaderInterface`  | Provide deferred command resolution.                                     |
| Consuming application     | Configure commands, dependencies, and the executable entry point.        |

## Console factory

`NomadRelay\Console\ConsoleFactory` is the public assembly entry point. It returns
a native Symfony Console application rather than a NomadRelay-specific application subclass.

```php
use NomadRelay\Console\ConsoleFactory;

$factory = new ConsoleFactory();

$application = $factory->create(
    name: 'NomadRelay',
    version: '0.1.0',
);
```

Native Symfony commands remain available. The factory does not execute a command
or boot a NomadRelay kernel. Command registration may nevertheless execute command
initialization logic.

### Assembly parameters

| Parameter       | Responsibility                                                   |
|-----------------|------------------------------------------------------------------|
| `name`          | Console application name.                                        |
| `version`       | Console application version.                                     |
| `commands`      | Optional sequentially indexed list of Symfony Command instances. |
| `commandLoader` | Optional Symfony CommandLoaderInterface implementation.          |

### Assembly process

```mermaid
flowchart TD
    Input[Assembly parameters] --> Collection[Validate command collection]
    Collection --> App[Create Symfony Application]
    App --> Direct[Validate and register direct commands]
    Direct --> Optional{Loader supplied?}
    Optional -->|No| Result[Return application]
    Optional -->|Yes| Names[Normalize and validate declared names]
    Names --> Decorator[Construct validating loader]
    Decorator --> Attach[Attach loader to application]
    Attach --> Result
```

The command collection is validated before application construction. Direct
commands are then validated and registered sequentially. Loader declarations
are validated against registered names before the loader is attached.

This order avoids triggering deferred resolution through the application's
`has()` method during initial collision validation.

## Direct command registration

Commands use the native Symfony `Command` contract. No custom command base class
or command attribute is required.

The following example assumes a command class supplied by the consuming project.

```php
use App\Console\HelloCommand;
use NomadRelay\Console\ConsoleFactory;

$application = (new ConsoleFactory())->create(
    name: 'NomadRelay',
    version: '0.1.0',
    commands: [new HelloCommand()],
);
```

The factory validates the primary name and aliases before passing each command
to Symfony. Duplicate names within a command and conflicts with previously
registered names, including native Symfony commands, are rejected.

Symfony remains responsible for deciding whether a command is enabled and
whether it can be registered.

## Built-in commands

NomadRelay Core provides built-in commands using the native Symfony command contract
and `SymfonyStyle` for presentation. They are not registered automatically by
`ConsoleFactory`. The consuming project selects commands and supplies their dependencies.

### Module listing

`NomadRelay\Console\Command\BuiltIn\ModuleListCommand` exposes `module:list`.
It receives a `ModuleRegistry` and displays all registered definitions, including
disabled modules, in registration order. The table contains the module identifier,
origin (`built-in` or `community`), and activation state (`enabled` or `disabled`).
Activation state describes registry configuration, not runtime module health.

```php
use NomadRelay\Console\Command\BuiltIn\ModuleListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Modules\ModuleRegistry;

/** @var ModuleRegistry $registry */

$application = (new ConsoleFactory())->create(
    name: 'NomadRelay',
    version: '0.1.0',
    commands: [new ModuleListCommand(registry: $registry)],
);

$application->run();
```

Run `module:list` through the consuming project's console entry point. An empty
registry produces an informational note and a successful exit code. The command
reads registry metadata without changing definitions or activation state, resolving
module instances, or booting the kernel. It does not provide filtering or JSON output.

### Route listing

`NomadRelay\Console\Command\BuiltIn\RouteListCommand` exposes `route:list`.
It receives a `Router` and displays validated route definitions using `SymfonyStyle`.
The table contains the route name, declared HTTP methods, and path.
Multiple methods are separated by a comma and a space. An empty method list is
represented by `ANY`. Implicit method matching behavior, such as HEAD for GET,
is not added to the displayed declarations.

```php
use NomadRelay\Console\Command\BuiltIn\RouteListCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Routing\Router;

/** @var Router $router */

$application = (new ConsoleFactory())->create(
    name: 'NomadRelay',
    version: '0.1.0',
    commands: [new RouteListCommand(router: $router)],
);

$application->run();
```

Run `route:list` through the consuming project's console entry point. An empty
route collection produces an informational note and a successful exit code.
Application routes appear first, followed by module routes in collection order.
The command delegates validation to `Router::routes()` and does not catch
`DuplicateRouteNameException` or `ConflictingRouteException`. Symfony Console
handles propagated exceptions according to its application configuration.

The command does not boot the kernel, call module `load()` methods, or execute
HTTP route handlers. However, the supplied router already holds module instances,
and collecting routes calls their `routes()` methods, which may have side effects.
The consuming project is responsible for supplying the appropriate router and
its dependencies. The command does not provide filtering or JSON output.

See [Routing](routing.md) for route collection and validation behavior.

### Module scaffolding

`NomadRelay\Console\Command\BuiltIn\MakeModuleCommand` exposes `make:module`.

The command generates Community module scaffolding using a supplied
`ModuleGenerator`. The consuming application explicitly configures the base
destination directory, base namespace, and Twig environment.

The command requires a single argument named `name`.

```sh
php bin/console make:module Weather
```

For a base directory of `src/Modules/Community` and a base namespace of
`App\Modules\Community`, the generated file is:

```text
src/Modules/Community/Weather/WeatherModule.php
```

The generated class implements `ModuleInterface` and provides an empty
`load()` method.

#### Command registration

The following example assumes that the consuming application has already
configured a `ModuleGenerator` and its Twig template loader.

```php
use NomadRelay\Console\Command\BuiltIn\MakeModuleCommand;
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Generator\ModuleGenerator;

/** @var ModuleGenerator $generator */
/** @var string $projectRoot */

$application = (new ConsoleFactory())->create(
    name: 'NomadRelay',
    version: '0.1.0',
    commands: [
        new MakeModuleCommand(
            generator: $generator,
            baseDirectory: $projectRoot . '/src/Modules/Community',
            baseNamespace: 'App\\Modules\\Community',
        ),
    ],
);

$application->run();
```

#### Exit codes

| Exit code       | Meaning                                            |
|-----------------|----------------------------------------------------|
| `0` (`SUCCESS`) | The module file was generated successfully.        |
| `1` (`FAILURE`) | File generation or Twig template rendering failed. |
| `2` (`INVALID`) | A generation argument was rejected.                |

The command delegates generation argument validation to `ModuleGenerator`
and file creation to the underlying generation infrastructure.

Expected generation exceptions are converted into error messages using
`SymfonyStyle`. Unexpected exceptions remain subject to the native Symfony
Console exception handling configuration.

#### Generation boundaries

The command does not:

- Overwrite existing module files.
- Register or enable generated modules.
- Modify Composer configuration.
- Discover PSR-4 namespace mappings.
- Generate database migrations.
- Boot the application kernel.

The destination directory and template environment must originate from trusted
application configuration. Exclusive file creation does not provide filesystem
isolation or protection against concurrent path replacement.

See [Generator architecture](generator.md) for template configuration,
validation rules, file creation guarantees, and generation limitations.

## Lazy command loading

The factory accepts the native Symfony `CommandLoaderInterface`. Consuming
projects can use Symfony loaders or provide their own compatible implementation.

The loader must declare every primary name and alias that its resolved commands
may expose. Declared names must be non-empty strings and must not contain duplicates
or conflict with names already registered in the application.

```php
use App\Console\HelloCommand;
use NomadRelay\Console\ConsoleFactory;
use Symfony\Component\Console\CommandLoader\FactoryCommandLoader;

// HelloCommand must expose the primary name app:hello.
$loader = new FactoryCommandLoader([
    'app:hello' => static fn (): HelloCommand => new HelloCommand(),
]);

$application = (new ConsoleFactory())->create(
    name: 'NomadRelay',
    version: '0.1.0',
    commandLoader: $loader,
);
```

The factory reads loader declarations without calling the loader's `get()` method.
The declarations are normalized into a sequential list and retained by the
internal decorator. The underlying loader is not queried again for new declarations.

### Deferred resolution

```mermaid
sequenceDiagram
    participant A as Symfony Application
    participant V as ValidatingCommandLoader
    participant L as Decorated loader
    A ->> V: has(name)
    V ->> L: has(name), if declared
    L -->> V: Availability
    V -->> A: Availability
    A ->> V: get(name), if available and not registered
    V ->> L: get(name)
    L -->> V: Command
    Note over V: Validate metadata and reserve names
    V -->> A: Validated command
    Note over A: Apply native registration lifecycle
```

The sequence illustrates successful deferred resolution. Invalid metadata or
conflicting reservations cause an exception before the decorator returns the
command to Symfony.

Symfony operations such as command discovery and listing may trigger resolution.
Deferred loading does not guarantee that only the command selected for execution
will be instantiated.

## Validating command loader

`ValidatingCommandLoader` implements Symfony's `CommandLoaderInterface` and is an
internal component, not a public extension contract.

It delegates command construction to the supplied loader and validates the
returned command before Symfony attempts registration.

### Resolution validation

- The primary name must not be null or empty.
- The requested name must match the primary name or one of its aliases.
- Every resolved name and alias must belong to the previously validated declarations.
- Names and aliases must not be repeated within the resolved command.
- A name must not already be reserved by a different primary command name.

### Name reservations

The decorator associates each validated name or alias with its primary command
name. The primary name represents the logical identity of the command, rather
than its PHP object identity.

For example, a command named `app:hello` with an alias `app:greet` reserves both
names for `app:hello`.

All metadata checks complete before reservations are updated. A validation failure
therefore does not partially reserve names from the rejected command.

Repeated resolutions of the same primary name may return different instances.
This permits repeated resolution attempts for disabled commands without introducing
false collisions based solely on object identity.

Reservations represent validated metadata, not confirmation of registration by
Symfony. They are retained for the lifetime of the decorator.

## PSR-11 integration

Symfony's `ContainerCommandLoader` provides interoperability with PSR-11 containers.
NomadRelay does not construct or require a specific container implementation.

```php
use App\Console\HelloCommand;
use NomadRelay\Console\ConsoleFactory;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\CommandLoader\ContainerCommandLoader;

/** @var ContainerInterface $container */

// The container must provide HelloCommand with the name app:hello.
$loader = new ContainerCommandLoader(
    $container,
    ['app:hello' => HelloCommand::class],
);

$application = (new ConsoleFactory())->create(
    name: 'NomadRelay',
    version: '0.1.0',
    commandLoader: $loader,
);
```

The consuming project is responsible for configuring service identifiers and
ensuring that services return compatible command instances. If a command exposes
aliases, those aliases must also be declared in the loader mapping and resolve
to the corresponding logical command.

## Command lifecycle

Symfony remains responsible for command activation and registration.

```mermaid
flowchart TD
    Resolved[Validated command] --> Associate[Associate application]
    Associate --> Enabled{Command enabled?}
    Enabled -->|No| Detach[Detach application]
    Detach --> Skip[Skip registration]
    Enabled -->|Yes| Register[Apply native registration checks]
    Register --> Registered[Register name and aliases]
```

The decorator does not call `isEnabled()` before returning a command. Symfony
associates the application before checking activation, and some command
implementations may depend on this association or perform deferred initialization.

Disabled deferred commands may retain name reservations even though Symfony does
not register them. Repeated resolutions with the same primary name are permitted.

### Execution boundaries

| Responsibility                                         | Owner                                |
|--------------------------------------------------------|--------------------------------------|
| Initial command and loader validation                  | ConsoleFactory                       |
| Deferred metadata validation and reservations          | ValidatingCommandLoader              |
| Command construction                                   | Consuming project or supplied loader |
| Activation, registration, input, output, and execution | Symfony Console                      |
| Container configuration and entry point                | Consuming project                    |
| Kernel booting, when required by a command             | Consuming project or command         |

A consuming project can execute the assembled application from its own console
entry point:

```php
$application->run();
```

## Validation and exceptions

| Exception                           | Meaning                                                                                  |
|-------------------------------------|------------------------------------------------------------------------------------------|
| `InvalidCommandDefinitionException` | Invalid collection, command type, name, alias, loader declaration, or resolved metadata. |
| `DuplicateCommandNameException`     | Duplicate names or a detected conflict with a registered or reserved name.               |

Both exceptions belong to `NomadRelay\Exception\Console`.
Initial validation failures occur during assembly. Deferred validation failures
occur when commands are resolved. Native Symfony and container failures are not
converted into NomadRelay exceptions by the factory or decorator.

## Encapsulation and design decisions

`ConsoleFactory` is final and readonly. The internal decorator is final and retains
readonly dependencies, with mutable state limited to its name reservations.

The implementation deliberately reuses Symfony's application, loaders, command
attributes, and execution lifecycle. It does not introduce a custom command
registry, container implementation, or application subclass.

## Limitations

- Loader declarations are fixed for the lifetime of the decorator; dynamic additions are not supported.
- The loader contract exposes names but not their ownership. A resolved command can claim a declared alias before its
  intended command is resolved. Symfony may then bypass the loader for that alias.
- Different instances with the same primary name are treated as the same logical command, even if their implementations
  differ.
- Reservations may remain after disabled commands or failed Symfony registration attempts.
- Metadata validation occurs before registration. Changes made during registration or after validation are not
  revalidated by the decorator.
- Direct command registration is progressive and is not rolled back if a later validation fails.
- Direct commands skipped by Symfony are not registered and do not provide the same reservation guarantees as deferred
  commands.
- NomadRelay does not independently enforce the complete Symfony command-name grammar.
- Native LazyCommand wrappers are validated through their exposed metadata, not by inspecting every underlying command
  implementation.
- The returned Symfony application remains mutable. Subsequent manual registration or loader replacement can bypass
  factory protections.
- Command validation is not a security sandbox and does not establish the trustworthiness of command or loader code.

## Testing

Console tests are organized by responsibility:

| Test file                                                          | Responsibility                                                             |
|--------------------------------------------------------------------|----------------------------------------------------------------------------|
| `tests/Unit/Console/ConsoleFactoryTest.php`                        | Assembly and initial validation.                                           |
| `tests/Unit/Console/CommandLoader/ValidatingCommandLoaderTest.php` | Deferred metadata validation and collision detection.                      |
| `tests/Integration/Console/ConsoleIntegrationTest.php`             | Native Symfony execution, aliases, lifecycle, and PSR-11 interoperability. |

The built-in module listing command is covered by `ModuleListCommandTest` under
`tests/Unit/Console/Command/BuiltIn/` and `ModuleListCommandIntegrationTest` under
`tests/Integration/Console/Command/BuiltIn/`.
The built-in route listing command is covered by `RouteListCommandTest` and
`RouteListCommandIntegrationTest` in the corresponding directories.

The built-in module scaffolding command is covered by `MakeModuleCommandTest`
and `MakeModuleCommandIntegrationTest` in the corresponding directories.
These tests cover successful generation, command arguments, exit codes,
existing file preservation, template failures, and execution through
`ConsoleFactory` using the bundled Twig template.

Shared `ConsoleTools` are available through `TestTools::console()` and provide
native Symfony command and application testers. Application testers disable
automatic process termination to protect the PHPUnit process.

```sh
vendor/bin/phpunit tests/Unit/Console
vendor/bin/phpunit tests/Integration/Console
composer check
```

See [testing infrastructure](../testing.md) for shared testing conventions.

## Future infrastructure

Additional built-in console commands and database migration integration
are planned capabilities. Built-in command selection remains the
responsibility of the consuming project.

See [application architecture](application.md) for the separate HTTP application
assembly and kernel lifecycle.
