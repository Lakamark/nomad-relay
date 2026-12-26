# NomadRelay Toolkit

NomadRelay Toolkit is a collection of reusable development,
diagnostic and administration tools for NomadRelay applications.

It builds on the public contracts and infrastructure provided by
[NomadRelay Core](https://github.com/Lakamark/nomad-relay-core).

## Development status

NomadRelay Toolkit is under active development.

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

The following examples assume that the application has registered
both generation commands and provides a `bin/console` entry point.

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

Choose one generation mode for each module. Existing destination
files are protected against overwriting.

Add a controller to an existing module or accept the interactive offer to create one.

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

Standalone distribution instructions will be provided when the
first development release becomes available.

### Monorepo development

From the monorepo root, install Toolkit dependencies.

```sh
composer install:toolkit
```

To install development dependencies for all packages:

```sh
composer install:all
```

The current development configuration uses a local Composer path
repository to resolve NomadRelay Core.

Composer creates a symbolic link or directory junction to the
local Core package when supported by the environment.

## Quality checks

Run all Toolkit quality checks from the monorepo root.

```sh
composer check:toolkit
```

Individual checks are also available.

| Command | Purpose |
|---|---|
| `composer validate:toolkit` | Validate Composer configuration |
| `composer test:toolkit` | Run the test suite |
| `composer analyse:toolkit` | Run static analysis |
| `composer lint:toolkit` | Check coding standards |
| `composer audit:toolkit` | Audit locked dependencies |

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
