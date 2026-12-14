# Generator architecture

## Overview

NomadRelay Core provides reusable infrastructure for generating Community module
scaffolding. The generators are independent of Symfony Console, HTTP application
assembly, kernel booting, and dependency injection container implementations.

The consuming application supplies the destination directory, base namespace,
and Twig environment. The Core does not impose an application directory structure.

## Architecture

```mermaid
flowchart TD
    Docs[Documentation] --> Architecture[Architecture]
    Docs --> Testing[Testing]
    Architecture --> Application[Application]
    Architecture --> HTTP[HTTP infrastructure]
    Architecture --> Routing[Routing]
    Architecture --> Console[Console]
    Architecture --> Generator[Generation infrastructure]
```

| Component                                           | Responsibility                                                                 |
|-----------------------------------------------------|--------------------------------------------------------------------------------|
| `ModuleGenerator`                                   | Validate arguments, construct the destination and render the module template.  |
| `FileGenerator`                                     | Create destination directories and write a new file exclusively.               |
| Twig `Environment`                                  | Resolve and render the supplied template.                                      |
| `MakeModuleCommand`                                 | Expose module generation through Symfony Console.                              |
| Consuming application                               | Configure trusted destinations, namespaces, template loading, and autoloading. |

## File generation

`NomadRelay\Generator\FileGenerator` provides exclusive file creation through
`generate(string $path, string $contents): void`.

```php
use NomadRelay\Generator\FileGenerator;

$generator = new FileGenerator();
$generator->generate(
    path: $destinationPath,
    contents: 'Generated contents',
);
```

The generator rejects empty paths, null bytes, and stream wrapper prefixes.
Parent directories are created using Symfony Filesystem. The destination is
opened in exclusive creation mode (`xb`), so an existing destination file is
not overwritten. Empty and binary contents are supported.

Reported incomplete writes and close failures trigger an attempt to remove the
incomplete file. If removal fails, the cleanup exception retains the original
failure as its previous exception. Created parent directories are not rolled back.

## Module generation

`NomadRelay\Generator\ModuleGenerator` exposes the following public method:

```php
public function generate(
    string $name,
    string $baseDirectory,
    string $baseNamespace,
): string;
```

The returned string is the generated file path. Arguments are validated before
template rendering or file generation.

### Argument validation

| Argument        | Rules                                                                                                 |
|-----------------|-------------------------------------------------------------------------------------------------------|
| `name`          | Starts with an uppercase ASCII letter, followed by zero or more ASCII letters or digits.              |
| `baseDirectory` | Must not be empty or whitespace-only, contain null bytes, or start with a stream wrapper prefix.      |
| `baseNamespace` | One or more backslash-separated ASCII identifier segments, each starting with a letter or underscore. |

The module name also rejects Windows reserved device names `CON`, `PRN`, `AUX`,
`NUL`, `COM1` through `COM9`, and `LPT1` through `LPT9`, case-insensitively.
These restrictions apply on all platforms for portability.

Namespace validation checks identifier syntax, not Composer PSR-4 mappings.
Destination validation does not establish filesystem containment or permissions.

### Template configuration

The bundled template is located at `templates/module/Module.php.twig` in the
Core package. The consuming application must configure a Twig loader capable
of resolving `Module.php.twig`.

The following example assumes that `$templateDirectory` points to the bundled
`templates/module` directory and `$baseDirectory` is the intended destination.

```php
use NomadRelay\Generator\FileGenerator;
use NomadRelay\Generator\ModuleGenerator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$twig = new Environment(
    new FilesystemLoader($templateDirectory),
    [
        'autoescape' => false,
        'strict_variables' => true,
    ],
);

$generator = new ModuleGenerator(
    new FileGenerator(),
    $twig,
);

$path = $generator->generate(
    name: 'Weather',
    baseDirectory: $baseDirectory,
    baseNamespace: 'App\\Modules\\Community',
);
```

The example disables automatic escaping because the template generates PHP,
not HTML. Strict variable validation is recommended. These options are supplied
by the consumer; `ModuleGenerator` does not configure the Twig environment.

### Generated structure

For the preceding example, the generator constructs the following destination
relative to `$baseDirectory`:

```text
Weather/
    WeatherModule.php
```

The template receives two variables:

| Variable    | Example                         |
|-------------|---------------------------------|
| `namespace` | `App\Modules\Community\Weather` |
| `className` | `WeatherModule`                 |

The bundled template produces:

```php
<?php

declare(strict_types=1);

namespace App\Modules\Community\Weather;

use NomadRelay\Contracts\Module\ModuleInterface;

final class WeatherModule implements ModuleInterface
{
    public function load(): void
    {
    }
}
```

The generated class provides a minimal implementation of `ModuleInterface`.
The consuming application remains responsible for autoloading, registration,
activation, dependencies, and subsequent module implementation.

## Exceptions

| Exception                            | Meaning                                                                          |
|--------------------------------------|----------------------------------------------------------------------------------|
| `InvalidGenerationArgumentException` | A supplied generation argument is invalid.                                       |
| `FileGenerationException`            | Directory creation, exclusive file creation, writing, closing, or cleanup fails. |
| `Twig\Error\Error`                   | Twig reports a template loading, syntax, or rendering failure.                   |

The NomadRelay exceptions belong to `NomadRelay\Exception\Generator`.
Twig errors propagate without conversion by `ModuleGenerator`. Rendering takes
place before file generation, so a rendering failure does not initiate the
FileGenerator write operation.

See [Console architecture](console.md) for command-level exception handling.

## Execution boundaries and limitations

- Generation requires trusted destination configuration and trusted templates.
- Parent symbolic links and junctions are permitted; the generators do not provide filesystem isolation.
- Exclusive creation protects an existing destination from ordinary overwrite attempts, not concurrent path replacement.
- File creation is not an atomic publication or durability guarantee.
- Cleanup is best-effort for reported write and close failures, not a general transaction or rollback mechanism.
- Parent directories may remain after a failed generation attempt.
- No Composer configuration is modified and no PSR-4 mapping is discovered or verified.
- Modules are not registered, enabled, loaded, or booted automatically.
- Migration scaffolding is not provided.
- Custom templates are not independently checked for PHP syntax or contract compliance by the generator.

## Testing

| Test file                                                                        | Responsibility                                                                   |
|----------------------------------------------------------------------------------|----------------------------------------------------------------------------------|
| `tests/Unit/Generator/FileGeneratorTest.php`                                     | File creation, argument validation, collisions, and filesystem failures.         |
| `tests/Unit/Generator/ModuleGeneratorTest.php`                                   | Module arguments, template variables, destination paths, and rendering failures. |
| `tests/Integration/Generator/ModuleGeneratorIntegrationTest.php`                 | Bundled template output and runtime module contract verification.                |
| `tests/Unit/Console/Command/BuiltIn/MakeModuleCommandTest.php`                   | Command arguments, output, exit codes, and file preservation.                    |
| `tests/Integration/Console/Command/BuiltIn/MakeModuleCommandIntegrationTest.php` | Explicit console registration and generation using the bundled template.         |

Tests use isolated temporary directories and shared Twig construction tools.
Link-related tests may be skipped when platform capabilities or permissions are
unavailable. Passing the suite on one platform does not establish compatibility
with every supported filesystem or operating system.

```sh
vendor/bin/phpunit tests/Unit/Generator
vendor/bin/phpunit tests/Integration/Generator
composer check
```

See [Testing infrastructure](../testing.md) for shared test tools and conventions.
