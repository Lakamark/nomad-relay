# Monorepo architecture

NomadRelay uses a monorepo to coordinate development across
independently distributed packages.

The primary objectives are to simplify maintenance, reduce duplicated
development infrastructure and support coordinated changes across
the ecosystem.

## Design objectives

- Maintain a single development repository.
- Preserve independent Composer distributions.
- Allow coordinated changes across packages.
- Keep package dependencies explicit.
- Preserve existing Git history.
- Centralize shared development workflows.
- Separate package development from distribution operations.
- Avoid unnecessary infrastructure and abstractions.

## Repository organization

The repository separates shared development infrastructure from
individual package implementations.

| Location | Responsibility |
| --- | --- |
| `packages/` | Independently distributed packages |
| `docs/` | Shared development and architecture documentation |
| `composer.json` | Development command orchestration |
| `composer.lock` | Root Composer dependency lock |
| `nomade-dist.json` | Package distribution mappings |
| `.github/workflows/` | Continuous integration |
| `CONTRIBUTING.md` | Shared contribution guidelines |
| `SECURITY.md` | Project security policy |

Each package is responsible for its own implementation, dependencies,
tests, documentation and distribution requirements.

## Package boundaries

Packages must remain independently usable outside the monorepo.

A package must not depend on the following resources.

- Undeclared dependencies installed by another package.
- Root development dependencies for runtime functionality.
- Files outside its distribution.
- Internal implementation details of another package.
- A specific monorepo checkout location.
- The presence of distribution tooling at runtime.

Dependencies between packages must be declared explicitly through
Composer and use supported public APIs.

Distribution tooling must remain outside the runtime dependency
graph of published packages.

## Package responsibilities

### Core

Core provides the reusable application infrastructure.

Its responsibilities include application lifecycle management,
module loading, dependency injection, HTTP handling, routing,
console integration and file generation.

Core remains independent of application-specific configuration,
database engines, persistence strategies and project conventions.

### Toolkit

Toolkit depends on Core through its public contracts. The package
foundation includes an integration test for Core's module contract.
Development and administration tools are planned.

During development, Composer resolves Core from `../core` through a
local path repository. Toolkit must remain usable independently of
Skeleton. See [Toolkit architecture](../../packages/toolkit/docs/architecture/README.md).

### Skeleton

The planned Skeleton will provide a starting point for applications
using the NomadRelay ecosystem.

It will own application conventions, configuration examples,
bootstrap files and integration choices.

Applications created from the Skeleton remain under the control
of their developers.

## Dependency direction

The intended dependency relationships are illustrated below.

```mermaid
flowchart TD
    Skeleton["Skeleton (planned)"] --> Core["Core"]
    Skeleton -.-> Toolkit["Toolkit (in development)"]
    Toolkit --> Core
    Application["Custom application"] --> Core
    Application -.-> Toolkit
```

Arrows point from a consumer to its dependency.
The dotted arrow represents an optional dependency.

Core must remain usable without Toolkit or Skeleton.

NomadeDist operates independently of this dependency graph.

Package consumers do not need NomadeDist to install or run
NomadRelay packages.

## Composer orchestration

The root Composer project coordinates development commands across
independently maintained packages.

Package-level Composer configurations remain responsible for
dependency declarations, autoloading, testing and package-specific
quality checks.

The root project delegates commands through the Composer
`--working-dir` option.

This allows contributors to execute package commands from the
repository root while preserving independent package environments.

The root project currently declares no runtime or development
package dependencies.

Each package maintains its own dependency installation and
development environment.

Git-based package distribution is handled independently by
NomadeDist.

### Development commands

The root Composer configuration provides a consistent entry point
for common development operations.

| Command | Responsibility |
| --- | --- |
| `composer check` | Run all available quality checks |
| `composer check:monorepo` | Validate the root Composer configuration |
| `composer install:all` | Install dependencies for Core and Toolkit |
| `composer install:core` | Install Core development dependencies |
| `composer validate:core` | Validate the Core Composer configuration |
| `composer test:core` | Run Core tests |
| `composer analyse:core` | Run Core static analysis |
| `composer lint:core` | Verify Core coding standards |
| `composer audit:core` | Audit locked Core dependencies |
| `composer check:core` | Run all Core quality checks |
| `composer install:toolkit` | Install Toolkit development dependencies |
| `composer validate:toolkit` | Validate the Toolkit Composer configuration |
| `composer test:toolkit` | Run Toolkit tests |
| `composer analyse:toolkit` | Run Toolkit static analysis |
| `composer lint:toolkit` | Verify Toolkit coding standards |
| `composer audit:toolkit` | Audit locked Toolkit dependencies |
| `composer check:toolkit` | Run all Toolkit quality checks |

Additional package commands may be introduced as new packages
become available.

Shared dependency management may be introduced when justified by
concrete development requirements.

## Development workflow

A single contribution may modify multiple packages when the changes
address a common concern.

Each affected package must remain independently functional and
satisfy its own quality requirements.

Cross-package changes should include integration coverage where
appropriate.

Changes to shared development infrastructure must preserve the
ability to distribute individual packages independently.

The development workflow separates the following responsibilities.

- Package implementation and testing.
- Dependency installation and validation.
- Static analysis and coding standards.
- Independent consumer validation.
- Package distribution and publication.

Contributors can develop and test packages without installing
the distribution tool.

See the [development guide](../development/getting-started.md)
for environment setup and available commands.

## Configuration ownership

Repository-wide configuration establishes shared development
conventions.

Package-specific configuration remains within each package when
required for independent development, testing or distribution.

Packages may override shared conventions when a documented technical
requirement justifies the difference.

| Configuration | Owner |
| --- | --- |
| Root Composer commands | Monorepo |
| Continuous integration workflows | Monorepo |
| Package distribution mappings | Monorepo |
| Runtime dependencies | Individual package |
| Development dependencies | Individual package |
| Autoloading rules | Individual package |
| Unit and integration tests | Individual package |
| Static analysis configuration | Individual package |
| Coding standards configuration | Individual package |
| Distribution archive exclusions | Individual package |
| Application-specific settings | Consuming application |

Credentials, authentication tokens and machine-specific secrets
must remain outside versioned configuration files.

## Distribution independence

NomadRelay separates the development repository from package
distribution repositories.

Each package maintains its own Composer identity, Git history,
release tags and versioning lifecycle.

Distribution mappings are defined in
[`nomade-dist.json`](../../nomade-dist.json).

NomadeDist handles package extraction, synchronization inspection,
local preparation and publication verification.

The distribution tool is maintained independently from the
NomadRelay ecosystem and is not required by applications consuming
published PHP packages.

A change to one package does not automatically require a release
of other packages.

Publication remains an explicit maintainer operation.

### Distribution architecture

```mermaid
flowchart TD
    Monorepo["NomadRelay monorepo"]
    Config["nomade-dist.json"]
    Dist["NomadeDist"]
    Core["Core distribution"]
    Toolkit["Toolkit distribution (planned)"]
    Skeleton["Skeleton distribution (planned)"]
    Composer["Composer consumers"]

    Monorepo -->|"Committed package history"| Dist
    Config -->|"Distribution mappings"| Dist

    Dist -->|"Verified publication"| Core
    Dist -.-> Toolkit
    Dist -.-> Skeleton

    Core --> Composer
    Toolkit -.-> Composer
    Skeleton -.-> Composer
```

The monorepo remains the primary development location.

Distribution repositories expose independently installable
packages with their own release history.

NomadeDist extracts package-specific Git history using subtree
operations and compares the extracted contents with the configured
destination.

Publication requires an eligible update, a valid local preparation
and explicit authorization.

The distribution workflow must respect repository permissions,
branch protection rules and existing publication history.

See [Package distribution](distribution.md) for the complete
distribution workflow and recovery procedures.

### Tooling boundaries

The development and distribution tools have distinct responsibilities.

| Tool | Responsibility |
| --- | --- |
| Composer | PHP dependency management and command orchestration |
| PHPUnit | Package behavior and regression testing |
| PHPStan | Static analysis |
| PHP_CodeSniffer | Coding standards verification |
| Git | Version control and repository history |
| NomadeDist | Package extraction, inspection, preparation and publication |
| GitHub Actions | Continuous integration and automated quality checks |

NomadeDist is a standalone executable maintained in its own
repository.

Its implementation language and release lifecycle remain
independent of the PHP packages distributed by NomadRelay.

## Continuous integration

The continuous integration workflow validates the monorepo and
its supported packages across multiple environments.

| Environment | Validation |
| --- | --- |
| Linux with PHP 8.4 | Monorepo, Core and Toolkit quality checks |
| Linux with PHP 8.5 | Monorepo, Core and Toolkit quality checks |
| Windows with PHP 8.5 | Monorepo, Core and Toolkit quality checks |
| Windows PowerShell 5.1 | Independent Core consumer smoke tests |

Package quality checks include dependency validation, automated
tests, static analysis, coding standards and security audits.

Independent consumer validation verifies that Core can be installed
and used outside the monorepo.

The NomadeDist repository maintains its own continuous integration
workflow and distribution-specific test suites.

The NomadRelay quality workflow does not publish packages,
create release tags or authorize remote distribution updates.

## Migration history

NomadRelay Core was initially developed as an independent repository.

The first monorepo integration imported version `v0.1.0-alpha.2`
with its complete Git history.

The migration preserved the original package contents and commit
history without rewriting existing releases.

Local migration experiments verified the following properties.

- Git history preservation.
- Reproducible package extraction.
- Independent package histories.
- Coordinated changes across multiple packages.
- Successive distribution updates.
- Distribution archive contents.
- Independent Composer installation.
- Consumer application behavior.

### Distribution tooling migration

The initial distribution tooling was implemented in PHP within
the monorepo.

Its responsibilities included Git process execution, package
extraction, transport policy enforcement, synchronization inspection
and distribution status reporting.

These responsibilities were subsequently transferred to
[NomadeDist](https://github.com/Lakamark/nomade-dist),
a standalone distribution tool written in Go.

The integration was validated using NomadeDist `v0.1.0-alpha.2`.

This transition removed distribution-specific PHP infrastructure
and its associated development dependencies from the monorepo.

Distribution-specific testing and maintenance are now handled
within the NomadeDist repository.

The migration preserves independent PHP package development,
existing package identities and distribution history.

## Related documentation

- [Documentation overview](../README.md)
- [Development guide](../development/getting-started.md)
- [Core architecture](../../packages/core/docs/architecture/README.md)
- [Contribution guidelines](../../CONTRIBUTING.md)
- [Package distribution](distribution.md)
- [NomadeDist repository](https://github.com/Lakamark/nomade-dist)
