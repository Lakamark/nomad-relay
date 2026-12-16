# Getting started with NomadRelay development

This guide explains how to prepare a local development environment
and run the quality checks from the monorepo root.

For application development using the published Core package, see
the [Core getting started guide](../../packages/core/docs/getting-started.md).

## Prerequisites

- Git.
- PHP 8.4.1 or later within the PHP 8.x series.
- Composer 2.
- PHP extensions required by the development dependencies.

The development workflow supports Windows and Linux.

## Repository structure

The monorepo contains independently distributed packages under
the `packages/` directory.

| Directory | Responsibility |
| --- | --- |
| `packages/core/` | NomadRelay Core |
| `docs/` | Monorepo documentation |

Each package maintains its own Composer configuration, dependencies,
tests and technical documentation.

The root Composer configuration provides commands for coordinating
development across packages.

## Install development dependencies

Open a terminal at the repository root.

Install the Core development dependencies.

```sh
composer install:core
```

This command delegates dependency installation to the Core package
and respects its existing `composer.lock` file.

The root project currently provides development scripts without
additional dependencies.

## Validate the environment

Verify that the installed dependencies satisfy the platform
requirements.

```sh
composer --working-dir=packages/core check-platform-reqs
```

Validate the root Composer configuration.

```sh
composer validate --strict
```

## Run quality checks

Run the available package quality checks from the repository root.

```sh
composer check
```

The current workflow includes:

- Core Composer configuration validation.
- PHPUnit tests.
- PHPStan static analysis.
- PHP coding standards verification.
- Dependency security auditing.

Some filesystem tests may be skipped when symbolic link support
is unavailable.

## Run individual checks

The root project exposes the following commands for Core development.

| Command | Purpose |
| --- | --- |
| `composer install:core` | Install development dependencies |
| `composer validate:core` | Validate the Core Composer configuration |
| `composer test:core` | Run the complete test suite |
| `composer analyse:core` | Run static analysis |
| `composer lint:core` | Verify coding standards |
| `composer audit:core` | Audit locked dependencies |
| `composer check:core` | Run all Core quality checks |

List the available Composer scripts at any time.

```sh
composer run-script --list
```

## Working on an individual package

Packages remain independently usable outside the monorepo.

To work directly on the Core, enter its directory and use its
own Composer commands.

```sh
cd packages/core

composer install
composer check
```

Package-specific development instructions remain available in the
[Core contribution guide](../../packages/core/CONTRIBUTING.md).

## Testing an independent consumer

The Core provides a PowerShell script that creates an isolated
consumer application from a Git archive.

Run the following command from the monorepo root using
Windows PowerShell 5.1 or a compatible PowerShell environment.

```powershell
.\packages\core\scripts\New-NomadRelayLab.ps1
```

The script validates the distribution layout, installs the package
without development dependencies and runs consumer smoke tests.

It uses committed Git content. Uncommitted changes are excluded
from the generated archive.

See the [Core consumer lab documentation](../../packages/core/scripts/README.md)
for additional information.

## Development workflow

Create a dedicated branch for each coherent change.

Follow the project's test-driven development practices and run
the relevant quality checks before submitting a contribution.

Review the [contribution guidelines](../../CONTRIBUTING.md) for
coding conventions, commit conventions and pull request requirements.

## Related documentation

- [Project overview](../../README.md)
- [Contribution guidelines](../../CONTRIBUTING.md)
- [Security policy](../../SECURITY.md)
- [Core documentation](../../packages/core/docs/README.md)
