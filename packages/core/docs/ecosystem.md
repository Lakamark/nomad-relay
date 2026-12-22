# NomadRelay ecosystem

If you are building a dashboard today, start with the
[Core walkthrough](getting-started.md). It covers a working HTTP module and
console command. Toolkit is in development. Skeleton is planned. The design
below describes their intended roles and may change.

## How the projects fit together

Arrows point from a project to a dependency. The dotted arrow shows an
optional dependency for applications that use their own project layout.

```mermaid
flowchart TD
    Skeleton["Skeleton project (planned)"] --> Core["NomadRelay Core"]
    Skeleton --> Toolkit["Toolkit (in development)"]
    Toolkit --> Core
    Custom["Custom PHP application"] --> Core
    Custom -. Optional .-> Toolkit
```

### Core · Implemented

Core resolves modules, boots the kernel, routes HTTP requests and assembles
a console. It provides a [default container](architecture/container.md)
and supports applications with their own PSR-11 container. Applications
can already register [built-in commands](architecture/console.md) to list
modules and inspect routes.

### Toolkit · In development

Toolkit provides module generation and the `make:module` command.

The Toolkit would package reusable console commands for installation,
configuration, diagnostics, module administration and maintenance.
An application could adopt these tools without starting from the Skeleton.
It would choose which commands to register and supply the configuration
and services they need.

For example, a database maintenance command would use the connection
configured by the application. A system diagnostic should still report
which requirements are missing when that connection is unavailable.
Advanced generators could be enabled for development separately.

### Skeleton · Planned

The Skeleton would give developers a starting project with HTTP and CLI
entry points, a shared bootstrap, example environment settings and module
configuration. The application owner could change these files after
installation.

The proposed Skeleton would declare Core and the Toolkit as runtime
dependencies in Composer's `require` section. This would let maintainers
update the libraries through Composer while keeping their own bootstrap,
configuration and modules. Changes to the starter files would be reviewed
and applied separately by the application owner.

## Operating a dashboard on a Raspberry Pi

Consider an administrator connecting over SSH after a dashboard stops
responding. The deployment was installed with `composer install --no-dev`.
The proposed design keeps the Toolkit available so the administrator can
investigate without installing the development toolchain.

1. A minimal console entry point loads the diagnostic commands without
   booting the HTTP kernel or resolving every application module.
2. Basic checks inspect the PHP runtime, configuration and required
   directories. If a database check fails, the remaining checks can still run.
3. The administrator reviews the report before choosing a maintenance
   action. The application decides which actions to expose in production.

This is a design goal for the Toolkit and Skeleton. The current Core
[console factory](architecture/console.md) already supports console
assembly independently of HTTP. Applications define their own command
selection and [persistence policy](architecture/persistence.md).

[Documentation index](README.md) · [Core architecture](architecture/README.md)
