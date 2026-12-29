# NomadRelay

**Give existing devices a second life.**

NomadRelay is a lightweight, modular PHP ecosystem for building
local-first dashboards and self-hosted applications.

The project aims to extend the useful life of existing devices by
moving application logic to a local server and providing interfaces
that can be accessed from a web browser.

## Motivation

Older tablets, computers and other connected devices can remain
useful long after their original software stops receiving updates.

NomadRelay explores how these devices can continue serving a purpose
through locally hosted applications, including household dashboards,
information displays and shared interfaces.

## Design principles

- Local-first operation without mandatory cloud services.
- Modular architecture with explicit dependencies.
- Compatibility with resource-constrained servers.
- Independent and reusable Composer packages.
- Application-owned configuration and infrastructure.
- Predictable behavior through automated testing.
- Simplicity and long-term maintainability.

## Ecosystem

| Project  | Responsibility                                     | Status  |
|----------|----------------------------------------------------|---------|
| Core     | Application foundations and modular infrastructure | Alpha   |
| Toolkit  | Development, diagnostics and administration tools  | Alpha   |
| Skeleton | Starter project with application conventions       | Alpha   |

### Core

NomadRelay Core provides the reusable foundations of the ecosystem.

- Application kernel and module lifecycle.
- Dependency injection and service configuration.
- HTTP routing and middleware.
- PSR-compatible HTTP infrastructure.
- Console integration.
- File and module generation.

Core remains independent of database engines, persistence strategies
and application-specific environment configuration.

[Core repository](https://github.com/Lakamark/nomad-relay-core)
· [Packagist](https://packagist.org/packages/lakamark/nomad-relay-core)

### Toolkit

[NomadRelay Toolkit](packages/toolkit/README.md) provides generators for
Community modules and controllers, application diagnostics and test helpers.

[Toolkit repository](https://github.com/Lakamark/nomad-relay-toolkit)
· [Packagist](https://packagist.org/packages/lakamark/nomad-relay-toolkit)

### Skeleton

[NomadRelay Skeleton](packages/skeleton/README.md) is a starter application
using the published Core and Toolkit packages. It provides an HTTP status
endpoint and a console for inspecting modules, routes and diagnostics.

[Skeleton repository](https://github.com/Lakamark/nomad-relay-skeleton)
· [Packagist](https://packagist.org/packages/lakamark/nomad-relay-skeleton)

## Project status

NomadRelay is under active development.

Core, Toolkit and Skeleton are available as alpha releases for evaluation. Public APIs,
package boundaries and application conventions may change before
the first stable release.

This monorepo serves as the central development repository for
the NomadRelay ecosystem.

NomadRelay Core has been integrated with its complete Git history
and remains independently distributed through Composer.

## Getting started

Create an application from the published Skeleton with Composer.

```sh
composer create-project lakamark/nomad-relay-skeleton my-app 0.1.0-alpha.1
```

For a standalone Core installation, see the [Core README](packages/core/README.md).

Requirements:

- PHP 8.4.1 or later within the PHP 8.x series.
- Composer 2.

## Development

The monorepo supports coordinated development across packages
while preserving independent distribution and versioning.

Each package declares its own dependencies and maintains its
own public API, tests and technical documentation.

### Development dependencies

From the repository root, install dependencies for all packages.

```sh
composer install:all
```

The root Composer project coordinates development commands.
Dependencies and development tools are managed independently
by each package.

### Quality checks

Run the available quality checks.

```sh
composer check
```

To check one package at a time, run the corresponding command below.

```sh
composer check:core
composer check:toolkit
composer check:skeleton
```

### Package distribution

NomadRelay uses [NomadeDist](https://github.com/Lakamark/nomade-dist)
as a standalone command-line tool for Git-based package distribution.

NomadeDist is required only for distribution operations.
It is not a PHP runtime dependency.

Package distribution mappings are defined in
[`nomade-dist.json`](nomade-dist.json).

From the monorepo root, verify the distribution environment
and inspect the configured packages.

```sh
nomade-dist doctor
nomade-dist list
nomade-dist status core
```

The status command compares the committed package history
with its configured distribution branch without publishing changes.

See the [distribution status guide](docs/development/getting-started.md#check-package-distribution-status)
for requirements, synchronization statuses and exit codes.

Review the [package distribution workflow](docs/architecture/distribution.md)
before preparing or publishing updates.

## Documentation

- [Changelog and package histories](CHANGELOG.md)
- [Documentation overview](docs/README.md)
- [Local development guide](docs/development/getting-started.md)
- [Core documentation](packages/core/docs/README.md)
- [Contribution guidelines](CONTRIBUTING.md)
- [Security policy](SECURITY.md)

## License

NomadRelay is distributed under the [MIT License](LICENSE).

Copyright (c) 2026 LakaMark
