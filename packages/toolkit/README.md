# NomadRelay Toolkit

NomadRelay Toolkit is a collection of reusable development,
diagnostic and administration tools for NomadRelay applications.

It builds on the public contracts and infrastructure provided by
[NomadRelay Core](https://github.com/Lakamark/nomad-relay-core).

## Development status

NomadRelay Toolkit is currently in its initial development phase.

The package foundation, dependency integration and quality checks
are available. The first development command is `make:module`.

Public APIs, command names and configuration formats may change
during development.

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
| Development commands | `make:module` |
| Application diagnostics | Planned |
| Administration tools | Planned |

## Architecture

Toolkit depends on Core through its public APIs and contracts.

Core remains independently usable without installing Toolkit.

Applications select the tools they require and provide their own
configuration, filesystem locations and integration decisions.

Toolkit must remain usable independently of the official
NomadRelay Skeleton.

See the [architecture documentation](docs/architecture/README.md)
for package boundaries, design principles and development guidelines.

## Requirements

- PHP 8.4.1 or later within the supported PHP 8.x series.
- Composer 2.
- NomadRelay Core.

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
