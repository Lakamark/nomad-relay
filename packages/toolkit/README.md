# NomadRelay Toolkit

[![Packagist](https://poser.pugx.org/lakamark/nomad-relay-toolkit/v/unstable)](https://packagist.org/packages/lakamark/nomad-relay-toolkit)
[![Downloads](https://poser.pugx.org/lakamark/nomad-relay-toolkit/downloads)](https://packagist.org/packages/lakamark/nomad-relay-toolkit)
![PHP](https://img.shields.io/badge/PHP-%5E8.4.1-777BB4)
[![MIT](https://img.shields.io/badge/license-MIT-blue)](LICENSE)
![Alpha](https://img.shields.io/badge/status-alpha-orange)
![PHPStan](https://img.shields.io/badge/PHPStan-level%20max-345995)

NomadRelay Toolkit is a collection of reusable development,
diagnostic and administration tools for NomadRelay applications.

It builds on the public contracts and infrastructure provided by
[NomadRelay Core](https://github.com/Lakamark/nomad-relay-core).

## Development status

NomadRelay Toolkit is in alpha. See the [changelog](https://github.com/Lakamark/nomad-relay-toolkit/blob/main/CHANGELOG.md)
and the [security policy](https://github.com/Lakamark/nomad-relay-toolkit/security/policy).

`make:module` supports
standard Community modules and HTTP modules with injectable
controllers.

Available features include:

- Single-file and multi-file generation.
- Explicit and attribute-based HTTP routing.
- Constructor dependency injection.
- In-process HTTP and JSON tests for Community modules.
- Generation previews.
- Destination collision detection.
- Filesystem overwrite protection.

Public APIs, command names and configuration formats may
change during development.

## Objectives

- Simplify repetitive development tasks.
- Provide reusable application development tools.
- Support application diagnostics and administration.
- Encourage consistent module organization.
- Reuse existing Core infrastructure.
- Preserve application-level configuration ownership.
- Remain independent of a specific application skeleton.

## Capabilities

| Capability | Status |
|---|---|
| Core dependency integration | Available |
| Automated quality checks | Available |
| [Module generation](docs/architecture/generator.md) | Available |
| [Development commands](docs/commands/README.md) | Available |
| HTTP module generation | Available |
| Attribute-based routing | Available |
| Generation previews | Available |
| Automatic controller discovery | Available |
| [HTTP module testing](docs/testing/README.md) | Available |
| [Diagnostic execution and reports](docs/architecture/diagnostics.md) | Available |
| [Fake diagnostics](docs/testing/fake-diagnostics.md) | Available |
| [`diagnostic:run`](docs/commands/diagnostic-run.md) | Available |
| Administration tools | Planned |

## Quick start

Toolkit provides reusable commands and generators that applications
can integrate into their own development environment.

### Register generator commands

> [!NOTE]
> `GeneratorConfig` and `GeneratorCommandFactory` are available
> on the development branch and are not included in v0.1.0-alpha.1.

The Toolkit provides a `GeneratorCommandFactory` that assembles
the module and controller generation commands using the bundled
Twig templates.

Create a `bin/console` entry point in your application.

```php
#!/usr/bin/env php
<?php

declare(strict_types=1);

use NomadRelay\Console\ConsoleFactory;
use NomadRelay\Toolkit\Configuration\GeneratorConfig;
use NomadRelay\Toolkit\Console\GeneratorCommandFactory;

require dirname(__DIR__) . '/vendor/autoload.php';

$config = GeneratorConfig::defaults(dirname(__DIR__));

$console = new ConsoleFactory()->create(
    name: 'My Application',
    version: 'dev',
    commands: new GeneratorCommandFactory()->create($config),
);

exit($console->run());
```

The default configuration uses the following conventions.

| Setting | Default |
|---|---|
| Module directory | `src/Modules` |
| Module namespace | `App\Modules` |

Verify that the generator commands are available.

```sh
php bin/console list make
```

### Customize generation settings

Applications can provide their own module directory and PHP
namespace without modifying the generator commands.

Replace the default configuration with the following example.

```php
$config = new GeneratorConfig(
    moduleDirectory: dirname(__DIR__) . '/src/Extensions',
    moduleNamespace: 'Acme\\Extensions',
);
```

Both `make:module` and `make:controller` use these settings.

Ensure that your application's Composer PSR-4 configuration
matches the generated directory and namespace.

### Register application-specific commands

The factory returns a list of Symfony Console commands.
To include your own commands, replace the console creation block above
and keep the final `exit($console->run());` line.

```php
$commands = [
    ...new GeneratorCommandFactory()->create($config),
    new App\Console\Command\ImportProductsCommand(),
];

$console = new ConsoleFactory()->create(
    name: 'My Application',
    version: 'dev',
    commands: $commands,
);
```

The `ImportProductsCommand` class in this example is supplied
by the application.

See the [generator architecture](docs/architecture/generator.md#choose-a-directory-and-namespace)
for configuration, validation and advanced integration options.

The examples below use the default settings. Choose one generation mode
for `Weather`. The generator refuses to overwrite existing files.

### Generate a Community module

```sh
php bin/console make:module Weather
```

### Generate an HTTP module

```sh
php bin/console make:module Weather --http
```

### Generate an HTTP module with route attributes

```sh
php bin/console make:module Weather --http --attributes
```

### Preview generation

```sh
php bin/console make:module Weather --http --attributes --dry-run
```

Preview an additional controller for an existing HTTP module. Remove
`--dry-run` to write the file.

```sh
php bin/console make:controller Forecast --module=Weather --attributes --dry-run
```

Modules generated with `--http --attributes` automatically discover
eligible controllers through NomadRelay Core.

Additional controllers generated with `--attributes` are discovered
without modifying the existing module class.

Modules using explicit routing require manual route registration.

See [make:controller](docs/commands/make-controller.md) for controller
generation and registration details.

### Generated HTTP module structure

```text
Weather/
├── WeatherModule.php
└── Controller/
    └── WeatherController.php
```

Both HTTP generation modes provide an injectable controller
and a default JSON endpoint.

| Property | Example |
|---|---|
| HTTP method | `GET` |
| Endpoint | `/api/weather` |
| Response status | `200 OK` |
| Content type | `application/json` |
| Response body | `[]` |

The application remains responsible for Composer autoloading,
module registration and activation.

See the [make:module command guide](docs/commands/make-module.md)
for complete examples and configuration requirements.

### Test a module

Use `ModuleTestApplication` to send requests through the Core HTTP pipeline.
You can test hand-written and generated modules without starting a web server.

[Run the greeting example](docs/testing/module-testing.md) or
[browse the testing API](docs/testing/README.md).

## Architecture

Toolkit depends on Core through its public APIs and contracts.

Core remains independently usable without installing Toolkit.

Applications select the tools they require and provide their own
configuration, filesystem locations and integration decisions.

Toolkit must remain usable independently of the official
NomadRelay Skeleton.

See the [architecture documentation](docs/architecture/README.md)
for package boundaries, design principles and development guidelines.

## Documentation

### Developer guides

- [Run application diagnostics](docs/architecture/diagnostics.md)
- [Test with fake diagnostics](docs/testing/fake-diagnostics.md)
- [Test Community modules](docs/testing/module-testing.md)
- [Run diagnostics from the console](docs/commands/diagnostic-run.md)
- [Command reference](docs/commands/README.md)
- [Generate Community modules](docs/commands/make-module.md)

### Architecture

- [Toolkit architecture](docs/architecture/README.md)
- [Module generation architecture](docs/architecture/generator.md)

### Related projects

- [NomadRelay Core](https://github.com/Lakamark/nomad-relay-core)
- [NomadRelay monorepo](https://github.com/Lakamark/nomad-relay)

## Requirements

- PHP 8.4.1 or later within the supported PHP 8.x series.
- Composer 2.
- NomadRelay Core `0.1.0-alpha.5` or a compatible later release.

## Installation

Toolkit is currently developed within the
[NomadRelay monorepo](https://github.com/Lakamark/nomad-relay).

### Installing the alpha in an application

Once Toolkit `0.1.0-alpha.1` is available on [Packagist](https://packagist.org/packages/lakamark/nomad-relay-toolkit),
merge these entries into your application's existing
`require` section.

```json
{
    "require": {
        "lakamark/nomad-relay-toolkit": "^0.1.0-alpha.1",
        "lakamark/nomad-relay-core": "^0.1.0-alpha.5"
    }
}
```

Composer applies the application's stability policy to transitive
dependencies. Explicitly allowing both alpha releases keeps the
default stable policy for other packages.

For an existing application with a lock file, run the following
command from the application root and review the lock file changes.

```sh
composer update lakamark/nomad-relay-toolkit lakamark/nomad-relay-core
```

For a new application without a lock file, run `composer install`.
Toolkit's development tools, including PHPUnit, are not required
to run diagnostics in the application.

### Standalone Toolkit checkout

From a standalone Toolkit checkout, run `composer install` to use
the public lock file and install the development tools. Run
`composer install --no-dev` for runtime dependencies only.
Neither installation requires a sibling Core checkout.

### Monorepo development

From the monorepo root, install Toolkit dependencies.

```sh
composer install:toolkit
```

To install development dependencies for all packages:

```sh
composer install:all
```

`composer install:toolkit` generates `composer.local.json` and uses
Composer's separate `composer.local.lock` in the Toolkit directory.
The local manifest links Core from `../core` through a symbolic link
or Windows directory junction. Both local files are ignored by Git.

Keep `composer.json` and `composer.lock` for standalone installations.
Running a plain `composer install` inside `packages/toolkit` can replace
the local Core link. Run `composer install:toolkit` from the monorepo
root to restore it.

## Quality checks

Run all Toolkit quality checks from the monorepo root.

```sh
composer check:toolkit
```

Individual checks are also available.

| Command | Purpose |
|---|---|
| `composer validate:toolkit` | Validate the public manifest and lock file |
| `composer validate:toolkit:local` | Validate the local manifest and lock file |
| `composer test:toolkit` | Run the test suite |
| `composer analyse:toolkit` | Run static analysis |
| `composer lint:toolkit` | Check coding standards |
| `composer audit:toolkit` | Audit the public lock file |
| `composer audit:toolkit:local` | Audit the local lock file |

### Package-level development

From the Toolkit package directory:

```sh
composer test
composer analyse
composer lint
composer check
```

The development environment uses:

- PHPUnit for automated testing.
- PHPStan at maximum analysis level.
- PHP_CodeSniffer with PSR-12 coding standards.

## Namespace

Toolkit uses PSR-4 autoloading.

| Namespace | Directory |
|---|---|
| `NomadRelay\Toolkit\` | `src/` |
| `NomadRelay\Toolkit\Tests\` | `tests/` |

## Package structure

```text
src/                 Toolkit implementation
tests/Unit/          Unit tests
tests/Integration/   Integration tests
tests/bootstrap.php  Test bootstrap
composer.json        Package configuration
phpunit.xml.dist     PHPUnit configuration
phpstan.neon.dist    PHPStan configuration
phpcs.xml.dist       Coding standards
```

## Design principles

- Keep responsibilities explicit.
- Prefer composition and dependency injection.
- Avoid unnecessary abstractions.
- Keep filesystem operations predictable.
- Protect existing application files.
- Test failure scenarios alongside successful operations.
- Preserve compatibility with supported Core contracts.

## Contributing

Development takes place in the
[NomadRelay monorepo](https://github.com/Lakamark/nomad-relay).

Review the
[contribution guidelines](https://github.com/Lakamark/nomad-relay/blob/main/CONTRIBUTING.md)
before submitting changes.

## License

NomadRelay Toolkit is distributed under the [MIT License](LICENSE).

Copyright (c) 2026 LakaMark.
