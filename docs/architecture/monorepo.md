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
- Avoid unnecessary infrastructure and abstractions.

## Repository organization

The repository separates shared development infrastructure from
individual package implementations.

| Location | Responsibility |
| --- | --- |
| `packages/` | Independently distributed packages |
| `docs/` | Shared development and architecture documentation |
| `composer.json` | Development command orchestration |
| `CONTRIBUTING.md` | Shared contribution guidelines |
| `SECURITY.md` | Project security policy |

Each package is responsible for its own implementation, dependencies,
tests, documentation and distribution requirements.

## Package boundaries

Packages must remain independently usable outside the monorepo.

A package must not depend on:

- Undeclared dependencies installed by another package.
- Root development dependencies for runtime functionality.
- Files outside its distribution.
- Internal implementation details of another package.
- A specific monorepo checkout location.

Dependencies between packages must be declared explicitly through
Composer and use supported public APIs.

## Package responsibilities

### Core

Core provides the reusable application infrastructure.

Its responsibilities include application lifecycle management,
module loading, dependency injection, HTTP handling, routing,
console integration and file generation.

Core remains independent of application-specific configuration,
database engines, persistence strategies and project conventions.

### Toolkit

The planned Toolkit will provide reusable development and
administration tools built on top of Core.

Applications will select the tools they require and provide
their own configuration.

The Toolkit must remain usable independently of the official
application Skeleton.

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
    Skeleton --> Toolkit["Toolkit (planned)"]
    Toolkit --> Core
    Application["Custom application"] --> Core
    Application -.-> Toolkit
```

Arrows point from a consumer to its dependency.
The dotted arrow represents an optional dependency.

Core must remain usable without Toolkit or Skeleton.

## Composer orchestration

The root Composer project coordinates development commands across
packages.

Package-level Composer configurations remain responsible for
dependency declarations, autoloading and package-specific scripts.

The current implementation uses Composer command delegation through
the `--working-dir` option.

This allows contributors to execute package commands from the
repository root while preserving independent package environments.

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

## Configuration ownership

Repository-wide configuration establishes shared development
conventions.

Package-specific configuration remains within each package when
required for independent development, testing or distribution.

Packages may override shared conventions when a documented technical
requirement justifies the difference.

## Distribution independence

NomadRelay separates the development repository from package
distribution repositories.

Individual packages can be extracted from their respective
directories using Git subtree operations.

Package distributions retain their own release history and
versioning.

A change to one package does not automatically require a release
of other packages.

## Migration history

NomadRelay Core was initially developed as an independent repository.

The first monorepo integration imported version `v0.1.0-alpha.2`
with its complete Git history.

The migration preserved the original package contents and commit
history without rewriting existing releases.

Local migration experiments verified:

- Git history preservation.
- Reproducible package extraction.
- Independent package histories.
- Coordinated changes across multiple packages.
- Successive distribution updates.
- Distribution archive contents.
- Independent Composer installation.
- Consumer application behavior.

Local extraction and integrity checks are implemented in
`scripts/distribution/`. Remote publication remains manual.

## Related documentation

- [Documentation overview](../README.md)
- [Development guide](../development/getting-started.md)
- [Core architecture](../../packages/core/docs/architecture/README.md)
- [Contribution guidelines](../../CONTRIBUTING.md)
- [Package distribution](distribution.md)
