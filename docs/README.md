# NomadRelay documentation

NomadRelay is a modular PHP ecosystem for building local-first
dashboards and self-hosted applications.

This documentation covers the development, architecture,
organization and distribution of the NomadRelay monorepo.

## Getting started

Choose the guide that matches your objective.

| Objective | Documentation |
| --- | --- |
| Build an application with Core | [Core getting started](../packages/core/docs/getting-started.md) |
| Set up a development environment | [Development guide](development/getting-started.md) |
| Understand the monorepo | [Monorepo architecture](architecture/monorepo.md) |
| Check package distribution status | [Distribution status guide](development/getting-started.md#check-package-distribution-status) |
| Understand package publication | [Publication workflow](architecture/distribution.md#publication-workflow) |
| Contribute to NomadRelay | [Contribution guidelines](../CONTRIBUTING.md) |
| Report a security vulnerability | [Security policy](../SECURITY.md) |

## Architecture

The architecture documentation describes the organization of the
monorepo and the relationships between its independently distributed
packages.

- [Monorepo architecture](architecture/monorepo.md)
- [Package boundaries](architecture/monorepo.md#package-boundaries)
- [Package responsibilities](architecture/monorepo.md#package-responsibilities)
- [Dependency direction](architecture/monorepo.md#dependency-direction)
- [Composer orchestration](architecture/monorepo.md#composer-orchestration)
- [Configuration ownership](architecture/monorepo.md#configuration-ownership)
- [Tooling boundaries](architecture/monorepo.md#tooling-boundaries)

## Package documentation

Each package maintains its own technical documentation, public API
and architectural decisions.

### Core

NomadRelay Core provides the reusable foundations of the ecosystem.

- [Documentation overview](../packages/core/docs/README.md)
- [Architecture](../packages/core/docs/architecture/README.md)
- [Public API](../packages/core/docs/public-api.md)
- [Installation](../packages/core/docs/installation.md)
- [Getting started](../packages/core/docs/getting-started.md)
- [Testing](../packages/core/docs/testing.md)
- [Troubleshooting](../packages/core/docs/troubleshooting.md)
- [Changelog](../packages/core/CHANGELOG.md)

### Toolkit

Toolkit is in development. Its first integration test checks that
Composer can load the Core module contract.

- [Toolkit overview](../packages/toolkit/README.md)
- [Toolkit architecture](../packages/toolkit/docs/architecture/README.md)

### Skeleton

The planned Skeleton will provide a starting point for
applications built with NomadRelay.

It will define application conventions, bootstrap files,
configuration examples and integration choices.

## Development

The root Composer project coordinates development commands across
independently maintained packages.

Each package manages its own dependencies, tests and quality
requirements.

- [Local development environment](development/getting-started.md)
- [Development dependencies](development/getting-started.md#install-development-dependencies)
- [Quality checks](development/getting-started.md#run-quality-checks)
- [Individual checks](development/getting-started.md#run-individual-checks)
- [Continuous integration](development/getting-started.md#continuous-integration)
- [Independent consumer testing](development/getting-started.md#testing-an-independent-consumer)
- [Contribution guidelines](../CONTRIBUTING.md)

## Package distribution

NomadRelay uses NomadeDist for Git-based package distribution.

NomadeDist is a standalone command-line application maintained
independently from the PHP packages.

It handles package extraction, synchronization inspection,
local preparation and publication verification.

- [Distribution architecture](architecture/distribution.md)
- [Distribution configuration](../nomade-dist.json)
- [Distribution environment and status](development/getting-started.md#check-package-distribution-status)
- [Distribution commands](architecture/distribution.md#distribution-commands)
- [Extraction and caching](architecture/distribution.md#extraction-and-caching)
- [Publication workflow](architecture/distribution.md#publication-workflow)
- [Local preparation](architecture/distribution.md#local-preparation)
- [Publication verification](architecture/distribution.md#publication-verification)
- [Failure recovery](architecture/distribution.md#failure-recovery)

NomadeDist is required only when performing distribution operations.

Package development, dependency installation and application
execution remain independent of the distribution tool.

### External tooling

- [NomadeDist repository](https://github.com/Lakamark/nomade-dist)
- [NomadeDist releases](https://github.com/Lakamark/nomade-dist/releases)
- [Installation guide](https://github.com/Lakamark/nomade-dist/blob/v0.1.0-alpha.2/docs/installation.md)
- [Command reference](https://github.com/Lakamark/nomade-dist/blob/v0.1.0-alpha.2/docs/commands/README.md)
- [Publication and recovery](https://github.com/Lakamark/nomade-dist/blob/v0.1.0-alpha.2/docs/publish.md)

The current distribution integration was validated using
NomadeDist `v0.1.0-alpha.2`.

Review repository ownership, destination configuration and
publication permissions before distributing packages.

## Migration history

The migration documentation records the transition from independent
development repositories to the NomadRelay monorepo.

It also documents the transition from the original PHP distribution
implementation to NomadeDist.

- [Monorepo migration history](architecture/monorepo.md#migration-history)
- [Distribution tooling migration](architecture/monorepo.md#distribution-tooling-migration)
- [Git history preservation](architecture/distribution.md#history-preservation)
- [Migration reference](architecture/distribution.md#migration-reference)

## Documentation scope

Monorepo documentation describes shared development practices,
package organization, distribution workflows and cross-package
integration.

Package documentation describes package-specific architecture,
public contracts, configuration and behavior.

Documentation in the development branch may describe changes
that have not yet been released.

When working with a published package, consult the documentation
corresponding to the installed version.

## Project information

- [Project overview](../README.md)
- [Contribution guidelines](../CONTRIBUTING.md)
- [Security policy](../SECURITY.md)
- [MIT License](../LICENSE)
