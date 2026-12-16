# Generate a community module

Use `ModuleGenerator` to create a PHP class implementing `ModuleInterface`.
The caller supplies a Twig environment, base directory and namespace.
The generator also works in a standalone PHP script.

## Generate a file

Save `bin/generate.php` in the [walkthrough project](../getting-started.md).
This example uses the standard Composer vendor directory and the template
shipped in the installed Core package.

```php
<?php

declare(strict_types=1);

use NomadRelay\Generator\FileGenerator;
use NomadRelay\Generator\ModuleGenerator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$templates = $root . '/vendor/lakamark/nomad-relay-core/templates/module';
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
mapping, then [register and enable](modules.md) the class explicitly.

## Expose the same generator through Symfony Console

To offer a command, keep the setup through construction of `$generator`
and replace the direct `generate()` call and output with the following.

```php
$command = new NomadRelay\Console\Command\BuiltIn\MakeModuleCommand(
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

[Console registration](console.md) · [Testing generators](../testing.md)
