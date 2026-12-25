# Community module and controller generation

The module generation subsystem creates standard and HTTP
Community modules from Twig templates.

It supports single-file and multi-file generation, explicit
and attribute-based routing, dependency injection and
generation previews.

Applications supply the Twig environment, destination directory
and base namespace.

The generator can be used programmatically or through the
Symfony Console integration.

For command usage and practical examples, see
[make:module](../commands/make-module.md).

## Generate a file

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

## Expose the same generator through Symfony Console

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

Generated HTTP modules separate module initialization,
route registration and request handling.

The application container resolves the module and injects
its controller through the constructor.

```mermaid
flowchart TD
    A[Application container] --> B[HTTP controller]
    B -->|Constructor injection| C[HTTP module]
    C --> D{Routing strategy}
    D -->|Explicit| E[RouteDefinition]
    D -->|Attributes| F[AttributeRouteReader]
    F --> E
    E --> G[Core Router]
    G --> H[Controller handler]
    H --> I[JSON response]
```

### Explicit routing

The generated module implements `ModuleInterface` and
`RoutesProviderInterface`.

Its `routes()` method creates route definitions and binds
handlers to the injected controller.

### Attribute-based routing

The generated module extends `AbstractHttpModule`.

Its `routes()` method combines inherited module route
discovery with controller route discovery.

```php
public function routes(): iterable
{
    yield from parent::routes();
    yield from AttributeRouteReader::read($this->controller);
}
```

Both module and controller attributes can coexist.

The Core router remains responsible for detecting duplicate
route names and conflicting route definitions.

### Dependency injection

Generated controllers use constructor injection through
the application's dependency injection container.

Concrete dependencies can be resolved through PHP-DI
autowiring when compatible with the application configuration.

Applications retain ownership of service definitions,
interface bindings and scalar configuration.

## Batch file writing

`GeneratedFileWriter` validates the complete collection of
destinations before delegating individual writes to Core.

Destination validation rejects:

- Existing destination files and directories.
- Symbolic links at destination paths.
- Duplicate destination paths.
- Equivalent canonical paths.
- Canonical paths differing only by ASCII letter case.

Canonicalization is performed using Symfony Filesystem.

ASCII case-insensitive comparison improves portability
between filesystems with different case sensitivity rules.

Original paths are preserved during filesystem operations.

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
