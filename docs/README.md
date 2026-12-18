# NomadRelay documentation

NomadRelay is a modular PHP ecosystem for building local-first
dashboards and self-hosted applications.

This documentation covers the development and organization of
the NomadRelay monorepo.

## Getting started

Choose the guide that matches your objective.

| Objective                        | Documentation                                                    |
|----------------------------------|------------------------------------------------------------------|
| Build an application with Core   | [Core getting started](../packages/core/docs/getting-started.md) |
| Set up a development environment | [Development guide](development/getting-started.md)              |
| Contribute to NomadRelay         | [Contribution guidelines](../CONTRIBUTING.md)                    |
| Report a security vulnerability  | [Security policy](../SECURITY.md)                                |
| Check package distribution status | [Distribution status guide](./development/getting-started.md#check-package-distribution-status) |

## Architecture

The following documents describe the organization of the monorepo
and the distribution model used by NomadRelay.

- [Monorepo architecture](architecture/monorepo.md)
- [Package distribution](architecture/distribution.md)

These documents cover package boundaries, dependency direction,
development workflows, Git history preservation and independent
package distribution.

## Package documentation

Each package maintains its own technical documentation, public API
and architectural decisions.

### Core

NomadRelay Core provides the reusable foundations of the ecosystem.

- [Documentation overview](../packages/core/docs/README.md)
- [Architecture](../packages/core/docs/architecture/README.md)
- [Public API](../packages/core/docs/public-api.md)
- [Installation](../packages/core/docs/installation.md)
- [Testing](../packages/core/docs/testing.md)
- [Troubleshooting](../packages/core/docs/troubleshooting.md)
- [Changelog](../packages/core/CHANGELOG.md)

### Toolkit

The Toolkit is planned to provide reusable development,
configuration, diagnostic and administration tools.

### Skeleton

The Skeleton is planned to provide a starting point for
applications built with NomadRelay.

## Development

- [Local development environment](development/getting-started.md)
- [Contribution guidelines](../CONTRIBUTING.md)

## Documentation scope

Monorepo documentation describes shared development practices,
package organization and cross-package integration.

Package documentation describes package-specific architecture,
public contracts, configuration and behavior.

Documentation in the development branch may describe changes
that have not yet been released.

When working with a published package, consult the documentation
corresponding to the installed version.

## Project information

- [Project overview](../README.md)
- [Security policy](../SECURITY.md)
- [MIT License](../LICENSE)
