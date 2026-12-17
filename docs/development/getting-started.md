# Getting started with NomadRelay development

This guide explains how to prepare a local development environment
and run the quality checks from the monorepo root.

For application development using the published Core package, see
the [Core getting started guide](../../packages/core/docs/getting-started.md).

## Prerequisites

- Git with `git subtree` available.
- Access to `proc_open` from PHP CLI.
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
| `scripts/distribution/` | Local package extraction and verification |
| `tests/` | Monorepo unit and integration tests |
| `docs/` | Monorepo documentation |

Each package maintains its own Composer configuration, dependencies,
tests and technical documentation.

The root Composer configuration provides commands for coordinating
development across packages.

## Install development dependencies

From the repository root, install both development environments.

```sh
composer install
composer install:core
```

Each command uses its own lock file. The root project installs PHPUnit
for the distribution tools. Core keeps its dependencies under
`packages/core/vendor/`.

## Validate the environment

Verify that the installed dependencies satisfy the platform
requirements.

```sh
composer check-platform-reqs
composer --working-dir=packages/core check-platform-reqs
```

Validate the root Composer configuration.

```sh
composer validate --strict
```

## Run quality checks

Run the monorepo and Core checks from the repository root.

```sh
composer check
```

Both projects validate their Composer configuration, check platform
requirements, run PHPUnit and audit locked dependencies. Core also
runs PHPStan and PHP_CodeSniffer.

The integration tests create temporary local Git repositories.
They exercise subtree extraction without publishing branches or tags.

Some filesystem tests may be skipped when symbolic link support
is unavailable.

## Run individual checks

Run these commands from the repository root.

| Command | Purpose |
| --- | --- |
| `composer test` | Run all monorepo tests |
| `composer test:unit` | Run monorepo unit tests |
| `composer test:integration` | Run monorepo integration tests |
| `composer check:monorepo` | Run all root quality checks |
| `composer install:core` | Install Core development dependencies |
| `composer validate:core` | Validate the Core Composer configuration |
| `composer test:core` | Run the Core test suite |
| `composer analyse:core` | Run static analysis |
| `composer lint:core` | Verify coding standards |
| `composer audit:core` | Audit locked dependencies |
| `composer check:core` | Run all Core quality checks |

List the available Composer scripts at any time.

```sh
composer run-script --list
```

## Continuous integration

Linux jobs run `composer check` with PHP 8.4 and 8.5. Windows runs
`composer check:monorepo` with PHP 8.5. A separate Windows PowerShell
5.1 job tests Core in an isolated consumer application.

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
