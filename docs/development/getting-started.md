# Getting started with NomadRelay development

This guide explains how to prepare a local development environment
and run the quality checks from the monorepo root.

For application development using the published Core package, see
the [Core getting started guide](../../packages/core/docs/getting-started.md).

## Prerequisites

- Git.
- PHP 8.4.1 or later within the PHP 8.x series.
- Composer 2.
- PHP extensions required by the package development dependencies.
- PHP ZIP extension (`ext-zip`) for the Toolkit archive test.

The development workflow supports Windows and Linux.

Package distribution has additional requirements documented in
[Check package distribution status](#check-package-distribution-status).

## Repository structure

The monorepo contains independently distributed packages under
the `packages/` directory.

| Path | Responsibility |
| --- | --- |
| `packages/core/` | NomadRelay Core |
| `packages/toolkit/` | NomadRelay Toolkit (in development) |
| `composer.json` | Development command orchestration |
| `nomade-dist.json` | Package distribution mappings |
| `docs/` | Monorepo documentation |
| `.github/workflows/` | Continuous integration |

Each package maintains its own Composer configuration, dependencies,
tests and technical documentation.

The root Composer project coordinates development commands across
packages without introducing shared runtime dependencies.

## Install development dependencies

From the repository root, install dependencies for both packages.

```sh
composer install:all
```

Each package has its own lock file and `vendor/` directory.
Toolkit links to the local Core checkout through a Composer path
repository. Changes to Core source files are visible immediately.
To work on Toolkit alone, run `composer install:toolkit` from the root.

The root Composer project currently declares no package dependencies.

## Validate the environment

Validate the root Composer configuration.

```sh
composer validate --strict
```

Verify the platform requirements for each package.

```sh
composer --working-dir=packages/core check-platform-reqs
composer --working-dir=packages/toolkit check-platform-reqs
```

## Run quality checks

Run all available quality checks from the repository root.

```sh
composer check
```

The root project validates its Composer configuration and delegates
package-specific quality checks to each supported package.

Both packages run the following checks.

- Composer configuration validation.
- Platform requirement verification.
- PHPUnit tests.
- PHPStan static analysis.
- PHP_CodeSniffer coding standards.
- Security audit of locked dependencies.

Some filesystem tests may be skipped when symbolic link support
is unavailable.

## Run individual checks

Run these commands from the repository root.

| Command | Purpose |
| --- | --- |
| `composer check` | Run all available quality checks |
| `composer check:monorepo` | Validate the root Composer configuration |
| `composer install:all` | Install dependencies for Core and Toolkit |
| `composer install:core` | Install Core development dependencies |
| `composer validate:core` | Validate the Core Composer configuration |
| `composer test:core` | Run the Core test suite |
| `composer analyse:core` | Run static analysis |
| `composer lint:core` | Verify coding standards |
| `composer audit:core` | Audit locked Core dependencies |
| `composer check:core` | Run all Core quality checks |
| `composer install:toolkit` | Install Toolkit development dependencies |
| `composer validate:toolkit` | Validate the Toolkit Composer configuration |
| `composer test:toolkit` | Run the Toolkit test suite |
| `composer analyse:toolkit` | Run static analysis |
| `composer lint:toolkit` | Verify coding standards |
| `composer audit:toolkit` | Audit locked Toolkit dependencies |
| `composer check:toolkit` | Run all Toolkit quality checks |

List the available Composer scripts at any time.

```sh
composer run-script --list
```

## Check package distribution status

NomadRelay delegates Git-based package distribution to
[NomadeDist](https://github.com/Lakamark/nomade-dist),
a standalone command-line application.

NomadeDist is required only for distribution operations.
PHP development and package quality checks can run independently.

### Requirements

- NomadeDist v0.1.0-alpha.2, the version validated with this workflow.
- Git with `git subtree` available.
- A complete Git history.
- Access to the configured distribution repository.

See the [NomadeDist installation guide](https://github.com/Lakamark/nomade-dist/blob/v0.1.0-alpha.2/docs/installation.md)
for installation instructions.

### Package configuration

Available packages are defined in
[`nomade-dist.json`](../../nomade-dist.json).

Each package definition specifies the following information.

- The repository-relative package directory.
- The remote distribution repository.
- The target distribution branch.

Review the configured destination before performing distribution
operations.

### Environment verification

Run the following commands from the monorepo root.

```sh
nomade-dist --version
nomade-dist doctor
nomade-dist list
```

The `doctor` command checks the local distribution environment.
Remote access is verified during inspection.

### Inspect a package

Inspect the Core distribution.

```sh
nomade-dist status core
```

Display additional diagnostic information.

```sh
nomade-dist status core --verbose
```

Request structured output for automation.

```sh
nomade-dist status core --json
```

Inspect all configured packages.

```sh
nomade-dist status --all
```

Inspection uses committed contents at `HEAD`.
Uncommitted working tree changes are excluded from the comparison.

NomadeDist maintains a local subtree extraction cache to reduce
repeated extraction work.

### Synchronization status

A successful package inspection reports one of the following statuses.

| Status | Description |
| --- | --- |
| `up to date` | The commits are identical or share history and have identical trees. |
| `update available` | The extracted package is ahead and the trees differ. |
| `distribution ahead` | The distribution is ahead and the trees differ. |
| `diverged histories` | Both histories have advanced independently and the trees differ. |
| `unrelated histories` | The histories have no common ancestor. |

A successful inspection does not imply that publication is safe.

For automated decisions, inspect the reported status and commit
identifiers in the JSON output.

### Exit codes

| Code | Meaning |
| --- | --- |
| `0` | Inspection completed successfully. |
| `1` | Configuration, package lookup, extraction, inspection, cleanup or timeout failure. |
| `2` | Invalid command-line arguments. |
| `130` | Recognized user interruption. |

All five synchronization statuses can produce exit code `0`.

Operational diagnostics are written to standard error.

### Network timeouts

NomadeDist applies independent timeouts to Git network operations.

| Operation | Default timeout |
| --- | ---: |
| Remote branch fetch | 30 seconds |
| Git push | 120 seconds |
| Post-publication verification fetch | 30 seconds |
| Temporary fetch reference cleanup | 5 seconds |

Local subtree extraction is outside the dedicated network timeouts.

If publication times out, inspect the remote destination before
retrying. The remote branch may already have been updated.

### Publication safety

The `status` command performs inspection only.

It may create local Git objects, persistent extraction cache
references and temporary fetch references.

It does not publish commits, push tags, merge distribution histories
or modify the working tree.

Publication requires a separate preparation and publication workflow.

Review the [package distribution documentation](../architecture/distribution.md)
before publishing changes.

## Continuous integration

GitHub Actions runs quality checks for the monorepo, Core and Toolkit
in the following environments.

| Operating system | PHP version |
| --- | --- |
| Linux | 8.4 |
| Linux | 8.5 |
| Windows | 8.5 |

Each environment runs `composer install:all`, `composer check` and
`composer test:toolkit:standalone`.

A separate Windows PowerShell 5.1 job validates Core in an isolated
consumer application.

Package publication is not performed by the quality-check workflow.

## Validate the Toolkit archive

After installing the development dependencies, run the standalone
suite from the monorepo root.

```sh
composer test:toolkit:standalone
```

`ToolkitArchiveTest` builds a temporary ZIP from `HEAD:packages/toolkit`.
Commit changes to the package on your working branch before testing.
Staged and unstaged changes to the package are excluded.

The test compares the case-sensitive file list and the contents of
each entry against the [Toolkit archive contents](../architecture/distribution.md#toolkit-archive-contents)
in the same commit. It checks the local Git export. Inspect the
downloaded archive separately when verifying a published release.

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
- [Toolkit documentation](../../packages/toolkit/README.md)
- [Core documentation](../../packages/core/docs/README.md)
