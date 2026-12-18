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
| `scripts/distribution/` | Package extraction, verification and distribution inspection |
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
and ParaTest for the distribution tools. Core keeps its dependencies under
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

### Run tests in parallel

Use `composer check` for a sequential run or to reproduce a failure
without concurrent workers. To run the same checks with parallel
monorepo tests, use Composer 2.8 or later and run:

```sh
composer check:parallel -- --processes=8
```

Only the root test suite runs in parallel. Core still runs its own
checks sequentially. The check scripts use `@no_additional_args`
to keep ParaTest options out of validation, platform checks, audits
and Core commands.

Omit `-- --processes=8` to let ParaTest choose the worker count.
Eight is an example. Try fewer workers if concurrent Git processes
slow down the machine.

For a focused run, select both the suite and the test name:

```sh
composer test:parallel -- --processes=4 --testsuite Integration --filter DistributionPrepare
```

Without `--testsuite Integration`, the filter also matches unit tests.
Use filters for focused runs and omit them for a full check.

ParaTest distributes individual tests across workers with `--functional`.
Each Git integration test owns a temporary directory. Distribution
preparation tests cache the initial Git history in memory once per
worker and restore it into separate repositories. Changes to branches,
the index and working files stay local to each test.

## Run individual checks

Run these commands from the repository root.

| Command | Purpose |
| --- | --- |
| `composer test` | Run all monorepo tests |
| `composer test:parallel` | Run monorepo tests in parallel |
| `composer test:unit` | Run monorepo unit tests |
| `composer test:integration` | Run monorepo integration tests |
| `composer check:monorepo` | Run all root quality checks |
| `composer check:monorepo:parallel` | Run root checks with parallel tests |
| `composer check:parallel` | Run root checks with parallel tests, then Core checks |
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
## Check package distribution status

The distribution status command compares a package extracted from
the current monorepo commit with its configured distribution branch.

Run the following command from the monorepo root:

```sh
composer distribution:status core
```

Alternatively, invoke the PHP entry point directly:

```sh
php scripts/distribution/status.php core
```

### Requirements

- A complete Git history.
- Git with `git subtree` available.
- Access to the configured distribution repository.
- Installed monorepo development dependencies.

The command inspects committed contents at `HEAD`.
Uncommitted working tree changes are excluded from the comparison.

### Package configuration

Available packages are defined in
`scripts/distribution/config/packages.php`.

Each package definition specifies:

- The repository-relative package directory.
- The remote distribution repository.
- The target distribution branch.

### Synchronization status

A successful inspection reports one of the following statuses.

| Status | Description | Exit code |
|---|---|---:|
| `up to date` | Both trees are identical and share a common history. | 0 |
| `update available` | The extracted package contains newer changes. | 0 |
| `distribution ahead` | The distribution contains newer changes. | 1 |
| `diverged histories` | Both histories have evolved independently with different contents. | 1 |
| `unrelated histories` | The histories have no common ancestor. | 1 |

Example output:

```text
core: up to date
```

### Exit codes

| Code | Meaning |
|---|---|
| `0` | Synchronized or an update is available. |
| `1` | Manual review is required. |
| `2` | Invalid arguments or unknown package. |
| `3` | Package extraction or distribution inspection failed with a runtime error. |

Synchronization results are written to standard output.
Usage information and execution errors are written to standard error.

### Publication safety

The command performs inspection only.

It may create local Git objects and temporary references while
extracting package contents and fetching the distribution branch.

It does not:

- Publish package changes.
- Push commits or tags.
- Create distribution branches.
- Modify the working tree.
- Merge distribution histories.

Temporary fetch references are removed after inspection.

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
