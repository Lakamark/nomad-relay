# Community module and controller generation

The module generation subsystem creates standard and HTTP
Community modules from Twig templates.

It supports single-file and multi-file generation, explicit
and attribute-based routing, dependency injection and
generation previews.

To use the bundled templates, [register both commands](#register-both-commands).
For custom Twig loaders or programmatic generation, see
[direct integration](#direct-integration).

## Register both commands

> [!NOTE]
> Toolkit v0.1.0-alpha.1 requires [manual setup](#direct-integration).
> The factory and configuration APIs below are part of the development branch.

The application chooses the project root and owns the console.
`GeneratorCommandFactory` locates the templates inside the Toolkit package
and builds the generators and wizards for `make:module` and `make:controller`.
Both commands use the same immutable `GeneratorConfig`.

In `bin/console`, after loading Composer, create the console as follows.
The [quick start](../../README.md#register-generator-commands) includes
the full entry point and an example with an application command.

```php
use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Toolkit\Configuration\GeneratorConfig;
use NomadRelay\Toolkit\Console\GeneratorCommandFactory;

$root = dirname(__DIR__);
$config = GeneratorConfig::defaults($root);
$factory = new GeneratorCommandFactory();

$console = new ConsoleFactory()->create(
    name: 'Dashboard',
    version: 'dev',
    commands: $factory->create($config),
);

exit($console->run());
```

Each call to `create()` builds a fresh command list. You can reuse the
factory for a second project without changing the first project's commands.
Within a single call, both generators share a Twig environment and a Core
`FileGenerator`.

## Choose a directory and namespace

By default, the module directory is `src/Modules` under the project root
and the base namespace is `App\Modules`. To change both, replace the
`$config` assignment above.

```php
$config = new GeneratorConfig(
    moduleDirectory: $root . '/src/Extensions',
    moduleNamespace: 'Acme\\Extensions',
);
```

Use an absolute directory to keep generation independent of the working
directory. Relative paths are also supported. For this example, add
`"Acme\\Extensions\\": "src/Extensions/"` to the application's existing
`autoload.psr-4` mappings in `composer.json` and run `composer dump-autoload`.

From the project root, generate an HTTP module and an additional controller.

```sh
php bin/console make:module Weather --http --attributes
php bin/console make:controller Forecast --module=Weather --attributes
```

Both commands write under `src/Extensions/Weather/`.

| File | Namespace |
|---|---|
| `WeatherModule.php` | `Acme\Extensions\Weather` |
| `Controller/WeatherController.php` | `Acme\Extensions\Weather\Controller` |
| `Controller/ForecastController.php` | `Acme\Extensions\Weather\Controller` |

[Register and enable the module](../commands/make-module.md#register-and-enable-the-module)
using the generated class. See [make:controller](../commands/make-controller.md)
for route discovery and explicit routing.

### Configuration validation

`GeneratorConfig::defaults()` validates the project root before appending
`src/Modules`. The constructor validates the module directory and namespace
before normalizing the path with `GenerationPath`.

- Directory paths must be nonblank and free of null bytes and stream wrappers.
- Namespace segments must start with an ASCII letter or underscore.
  Subsequent characters may also be ASCII digits. Empty segments are invalid.

Invalid settings raise `NomadRelay\Exception\Generator\InvalidGenerationArgumentException`.
Constructing the configuration does not create directories, check write
permissions or verify Composer mappings.

## Direct integration

Use the following examples to control Twig or register a single command.

### Generate a file

Save `bin/generate.php` in the application that loads Core and Toolkit through Composer.
This example uses the standard Composer vendor directory and the template
shipped in the installed Toolkit package.

```php
<?php

declare(strict_types=1);

use NomadRelay\Generator\FileGenerator;
use NomadRelay\Toolkit\Generator\Module\ModuleGenerator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$templates = $root . '/vendor/lakamark/nomad-relay-toolkit/templates/module';
$twig = new Environment(
    new FilesystemLoader($templates),
    ['autoescape' => false, 'strict_variables' => true],
);

$generator = new ModuleGenerator(new FileGenerator(), $twig);
$path = $generator->generate(
    name: 'Weather',
    baseDirectory: $root . '/src/Modules',
    baseNamespace: 'App\\Modules',
);

echo $path, PHP_EOL;
```

Run `php bin/generate.php` once. Verify the result with
`php -l src/Modules/Weather/WeatherModule.php`. The class name is
`App\Modules\Weather\WeatherModule`. Calling the generator again for
the same path fails to protect existing work.

The supplied [template](../../templates/module/Module.php.twig) receives
`namespace` and `className`. A custom loader must resolve `Module.php.twig`.
Use trusted templates and review generated code. Check the project's PSR-4
mapping, then register and enable the class explicitly.

### Expose the same generator through Symfony Console

To offer a command, keep the setup through construction of `$generator`
and replace the direct `generate()` call and output with the following.

```php
$command = new NomadRelay\Toolkit\Console\Command\BuiltIn\MakeModuleCommand(
    generator: $generator,
    baseDirectory: $root . '/src/Modules',
    baseNamespace: 'App\\Modules',
);

$console = new NomadRelay\Console\ConsoleFactory()->create(
    name: 'Dashboard',
    version: '0.1.0',
    commands: [$command],
);

$console->setAutoExit(false);
exit($console->run());
```

Run `php bin/generate.php make:module Forecast`. The command returns
`SUCCESS` on creation, `INVALID` for invalid generator arguments and
`FAILURE` for file or Twig errors.

## Generation architecture

The generation subsystem separates template rendering,
generation results and filesystem operations.

| Component | Responsibility |
|---|---|
| `ModuleGenerator` | Coordinates validation, rendering and generation. |
| `ModuleGenerationOptions` | Represents and validates generation options. |
| `GeneratedFile` | Represents a destination path and rendered contents. |
| `ModuleGenerationResult` | Provides an immutable collection of generated files. |
| `GeneratedFileWriter` | Validates destination availability and writes file batches. |
| `FileGenerator` | Performs individual filesystem writes through Core. |

The Toolkit owns module generation conventions and templates.
Core provides the underlying filesystem operations.

### Generation workflow

```mermaid
flowchart TD
    A[Application or console command] --> B[ModuleGenerator]
    B --> C[Validate arguments]
    C --> D[Render Twig templates]
    D --> E[GeneratedFile collection]
    E --> F[ModuleGenerationResult]
    F --> I[GeneratedFileWriter]
    I --> J[Validate destinations]
    J --> G{Dry run}
    G -->|Yes| H[Return preview]
    G -->|No| K[Core FileGenerator]
    K --> L[Return generation result]
```

All required templates are rendered before filesystem writes
begin. A rendering failure therefore prevents the generator
from writing any files for that operation.

## Generation options

`ModuleGenerationOptions` is an immutable value object that
describes a single generation request.

```php
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;

$options = new ModuleGenerationOptions(
    dryRun: false,
    http: true,
    attributes: true,
);
```

| Property | Default | Purpose |
|---|---|---|
| `dryRun` | `false` | Render files without writing them. |
| `http` | `false` | Generate an HTTP module and controller. |
| `attributes` | `false` | Enable attribute-based route discovery. |

Attribute-based routing requires HTTP generation.

Invalid option combinations raise
`InvalidGenerationArgumentException`.

Options apply only to the current generation request.

## Multi-file generation

Use `generateFiles()` when the caller needs access to every
generated file.

```php
use NomadRelay\Toolkit\Generator\Module\ModuleGenerationOptions;

$result = $generator->generateFiles(
    name: 'Weather',
    baseDirectory: $root . '/src/Modules',
    baseNamespace: 'App\\Modules',
    options: new ModuleGenerationOptions(
        http: true,
    ),
);

foreach ($result as $file) {
    echo $file->path, PHP_EOL;
}
```

The generator returns files in deterministic generation order.

The primary module file appears first, followed by its
controller when HTTP generation is enabled.

| Generation mode | Files |
|---|---|
| Standard | `WeatherModule.php` |
| HTTP | `WeatherModule.php`, `Controller/WeatherController.php` |
| HTTP with attributes | `WeatherModule.php`, `Controller/WeatherController.php` |

### Single-file API compatibility

The existing `generate()` method delegates generation to
`generateFiles()` and returns the primary module path.

```php
$path = $generator->generate(
    name: 'Weather',
    baseDirectory: $root . '/src/Modules',
    baseNamespace: 'App\\Modules',
);
```

When HTTP generation is enabled, `generate()` still generates
all required files. Its return value remains the primary
module path.

Use `generateFiles()` to inspect the complete result.

## Generated files

`GeneratedFile` is an immutable representation of a rendered
file.

```php
use NomadRelay\Toolkit\Generator\File\GeneratedFile;

$file = new GeneratedFile(
    path: '/project/src/Modules/Weather/WeatherModule.php',
    contents: $renderedContents,
);
```

The object preserves the supplied path and contents.

Blank paths and paths containing null bytes are rejected.
Empty file contents are permitted.

Creating a `GeneratedFile` does not access the filesystem.

## Generation results

`ModuleGenerationResult` provides a non-empty, ordered
collection of `GeneratedFile` objects.

Generation results support iteration and counting.

```php
echo count($result), PHP_EOL;

foreach ($result->paths() as $path) {
    echo $path, PHP_EOL;
}
```

Rendered contents remain available to the caller.

```php
foreach ($result as $file) {
    echo $file->contents, PHP_EOL;
}
```

| Member | Purpose |
|---|---|
| `$result->files` | Access the generated file collection. |
| `$result->dryRun` | Determine whether generation was simulated. |
| `$result->paths()` | Retrieve destination paths in generation order. |
| `count($result)` | Retrieve the number of generated files. |

The result validates collection integrity and rejects exact
duplicate paths.

Filesystem-specific destination checks are performed separately
by `GeneratedFileWriter`.

## Preview generation

Dry-run generation validates arguments and renders templates
and checks destination availability without writing files.

```php
$result = $generator->generateFiles(
    name: 'Weather',
    baseDirectory: $root . '/src/Modules',
    baseNamespace: 'App\\Modules',
    options: new ModuleGenerationOptions(
        dryRun: true,
        http: true,
        attributes: true,
    ),
);

foreach ($result->paths() as $path) {
    echo $path, PHP_EOL;
}
```

Preview results expose the same file paths and rendered
contents as a corresponding generation request.

A preview checks for duplicate and occupied destinations.
It cannot guarantee write permissions or prevent later filesystem changes.

## Template selection

The generator selects module templates according to the
requested generation mode.

| Template | Purpose |
|---|---|
| [`Module.php.twig`](../../templates/module/Module.php.twig) | Standard Community module. |
| [`HttpModule.php.twig`](../../templates/module/HttpModule.php.twig) | HTTP module with explicit routes. |
| [`AttributeHttpModule.php.twig`](../../templates/module/AttributeHttpModule.php.twig) | HTTP module with attribute discovery. |
| [`HttpController.php.twig`](../../templates/module/HttpController.php.twig) | Shared HTTP controller template. |

### Module template variables

| Variable | Example |
|---|---|
| `namespace` | `App\Modules\Weather` |
| `className` | `WeatherModule` |
| `moduleName` | `Weather` |

### Controller template variables

| Variable | Example |
|---|---|
| `namespace` | `App\Modules\Weather` |
| `className` | `WeatherController` |
| `moduleName` | `Weather` |
| `attributes` | `true` |

The controller template appends the `Controller` namespace
segment and conditionally generates routing attributes.

Custom template loaders must resolve every template required
by the selected generation mode.

## HTTP module architecture

Generated HTTP modules separate module initialization, route
registration and request handling.

Toolkit supports two routing strategies. Both use the routing
infrastructure provided by NomadRelay Core.

| Generation mode | Routing strategy | Controller resolution |
|---|---|---|
| `--http` | Explicit route definitions | Module constructor injection |
| `--http --attributes` | Automatic controller discovery | Core controller resolver |

### Routing workflow

```mermaid
flowchart TD
    Module[Generated HTTP module] --> Strategy{Routing strategy}
    Strategy -->|Explicit| Provider[Module route provider]
    Strategy -->|Attributes| Discovery[Controller discovery]
    Discovery --> Resolver[PSR-11 controller resolution]
    Resolver --> Reader[Attribute route reader]
    Provider --> Router[Core router]
    Reader --> Router
    Router --> Validation[Route validation]
    Validation --> Handler[Controller handler]
```

### Explicit routing

The generated module implements `ModuleInterface` and
`RoutesProviderInterface`.

Its constructor receives the primary controller through dependency
injection.

The `routes()` method creates route definitions and binds handlers
to the injected controller.

Additional controller actions require explicit route registration.

### Attribute-based routing

The generated module extends `AbstractHttpModule` and declares
the `#[DiscoverControllers]` attribute.

```php
use NomadRelay\Attribute\Routing\DiscoverControllers;
use NomadRelay\Modules\AbstractHttpModule;

#[DiscoverControllers]
final class WeatherModule extends AbstractHttpModule
{
}
```

The generated module inherits attribute-based module routing
from `AbstractHttpModule`.

Core handles controller discovery separately through its controller
route provider and route collection.

The generated module requires neither a controller constructor
argument nor a custom `routes()` implementation.

### Controller discovery

For each enabled module that opts into discovery, Core locates
eligible controller classes in the module's `Controller` directory.

Controllers are processed in deterministic order and resolved
through the application container.

Core reads route attributes from the resolved controller instances
and collects their route definitions.

Successfully collected controller routes are retained for the
lifetime of the controller route collection.

Additional attributed controllers can be generated without
modifying the existing module class.

See the [Core controller discovery guide](https://github.com/Lakamark/nomad-relay-core/blob/v0.1.0-alpha.5/docs/architecture/controller-discovery.md)
for discovery conventions and eligibility rules.

### Route validation

Application routes, module routes and discovered controller
routes share the same Core validation rules.

Module and controller route attributes can coexist.

The Core router detects duplicate route names and conflicting
route definitions across all route sources.

Avoid manually registering controller routes that are already
provided through automatic discovery.

### Dependency injection

Both routing strategies support controller constructor injection.

Concrete dependencies can be resolved through PHP-DI autowiring
when compatible with the application configuration.

Applications retain ownership of service definitions,
interface bindings and scalar configuration.

### Runtime independence

Toolkit generates the module and controller source files.

Generated HTTP modules rely on NomadRelay Core at runtime.
Applications can use the generated modules without installing
Toolkit as a production dependency.

Automatic controller discovery requires NomadRelay Core
`0.1.0-alpha.4` or a compatible later release.

### Existing generated modules

Updating Toolkit does not rewrite previously generated modules.

Existing modules may continue using their original routing strategy.

When migrating an existing module to automatic controller discovery:

1. Ensure the installed Core version supports controller discovery.
2. Declare `#[DiscoverControllers]` on the module class.
3. Verify that controller classes follow the discovery conventions.
4. Remove redundant controller route registrations.
5. Remove unused controller constructor dependencies.
6. Verify the resulting routes and HTTP responses.

Preserve application-specific initialization and manually declared
routes that are still required.

### Failure behavior

The writer performs destination checks before creating files.

A destination conflict detected during this phase prevents
the entire batch from being written.

Filesystem operations remain non-transactional.

A failure during the writing phase may leave previously
generated files or directories in place.

The writer does not guarantee rollback, filesystem isolation
or protection against concurrent destination changes.

## Validation and filesystem behavior

- Choose a name beginning with an uppercase ASCII letter followed by
  letters or digits. Reserved device names such as `CON` and `COM1` fail.
- Namespace segments start with a letter or underscore and continue with
  letters, digits or underscores. Supply a nonblank local directory
  without null bytes or stream wrappers.
- `FileGenerator::generate(path: $path, contents: $contents)` creates
  missing parent directories and opens the destination for exclusive
  creation. Invalid arguments raise `InvalidGenerationArgumentException`.
  Filesystem failures raise `FileGenerationException`.
- A symbolic link at the destination raises `FileGenerationException`
  before the file is opened. This includes dangling links with relative
  or absolute targets. The link stays in place and a missing target stays
  absent. Inspect the destination before choosing a different output path.
- Use a trusted destination. Parent symlinks and junctions can redirect a
  write. Exclusive creation does not guarantee atomic publication or
  durability. Cleanup after a failed write is best effort and parent
  directories can remain.

The generator leaves Composer configuration, module activation and
database schemas to the application.

[Toolkit architecture](README.md)

## Shared generation lifecycle

`AbstractGenerator` keeps Twig and the batch writer private.
Concrete readonly generators use the shared argument validator and
the final protected methods `renderFile()` and `writeFiles()`.
Each `GenerationContextInterface` implementation provides `template()`,
`destination()` and `variables()` without touching the filesystem.

`ModuleGenerationContext` selects the standard, HTTP or attribute module
template. `ControllerGenerationContext` supplies the namespace, class name,
attribute flag, route name and path. The primary controller uses the lowercase
module segment alone. Additional controllers append their own lowercase
segment. Both use the same Twig template.

`ControllerGenerator::generate()` requires an existing module file.
`ControllerWizard` checks the validated target before offering `ModuleWizard`.
For a new HTTP module, `ModuleGenerator::generateFiles()` accepts an optional
controller name to render the entire batch before checking destinations.
A matching primary name produces one controller. Existing module files
are never rewritten. The installer owns loader configuration and registration.

See [make:controller](../commands/make-controller.md) for composition,
cancellation, exit codes and route registration.
