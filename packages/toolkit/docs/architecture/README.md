# Toolkit architecture

NomadRelay Toolkit provides reusable development, diagnostic
and administration capabilities for applications built with
NomadRelay Core.

This document defines the architectural direction and boundaries
of the package as development progresses.

## Design objectives

- Simplify application development.
- Reduce repetitive implementation work.
- Reuse public Core contracts and infrastructure.
- Keep individual tools independently testable.
- Preserve application ownership of configuration.
- Support different application structures.
- Minimize runtime dependencies.
- Avoid unnecessary infrastructure and abstractions.

## Architectural boundaries

The NomadRelay ecosystem separates application infrastructure,
development tools and application conventions.

| Component | Responsibility |
|---|---|
| Core | Reusable application infrastructure |
| Toolkit | Development, diagnostic and administration tools |
| Skeleton | Application structure, configuration and conventions |
| Application | Business logic and integration decisions |

Each component maintains its own responsibilities and dependency
boundaries.

## Dependency direction

```mermaid
flowchart TD
    Application["Application"] --> Core["Core"]
    Application -.-> Toolkit["Toolkit"]
    Toolkit --> Core
    Skeleton["Skeleton (planned)"] --> Core
    Skeleton -.-> Toolkit
```

Arrows represent dependency direction.
Dotted arrows represent optional dependencies.

Core must remain usable without Toolkit.

Toolkit must remain usable without Skeleton.

Applications decide which Toolkit capabilities they install,
register and expose.

## Core integration

Toolkit may depend on public Core contracts and supported APIs.

Potential integration points include:

- Module contracts and definitions.
- Application lifecycle management.
- Console command integration.
- Dependency injection.
- Filesystem generation.
- Routing metadata.
- Configuration validation.

Toolkit should reuse existing Core behavior whenever it satisfies
the requirements of a tool.

Changes to shared application infrastructure belong in Core when
they provide general-purpose capabilities independently of Toolkit.

Toolkit must avoid dependencies on private Core implementation
details.

## Toolkit responsibilities

### Development tools

Development tools help developers create and maintain application
components.

Planned capabilities include:

- Module generation.
- Application component scaffolding.
- Development environment inspection.
- Project structure validation.

Generated application code remains under the control of the
application developer.

### Diagnostic tools

Diagnostic tools help developers understand application state
and identify configuration problems.

Potential capabilities include:

- Registered module inspection.
- Dependency diagnostics.
- Configuration validation.
- Application environment checks.

Diagnostic operations should avoid modifying application state
unless explicitly documented.

### Administration tools

Administration tools provide application maintenance capabilities
that can be enabled by an application.

Potential capabilities include:

- Cache management.
- Application maintenance commands.
- Migration management.
- Operational diagnostics.

Applications retain responsibility for authorization, deployment
policies and access restrictions.

## Command-line architecture

Console commands provide an interface between users and Toolkit
operations.

Command implementations should:

- Parse and validate user input.
- Delegate operations to dedicated services.
- Present actionable diagnostics.
- Return predictable exit codes.
- Support automated execution where appropriate.

Reusable operations should remain accessible independently of
the console interface.

The following diagram illustrates the intended separation of
responsibilities.

```mermaid
flowchart TD
    Command["Console command"] --> Service["Toolkit service"]
    Application["Application code"] --> Service
    Service --> Core["Core public APIs"]
    Service --> Configuration["Application configuration"]
```

Services should remain independently testable without requiring
an interactive terminal.

## Code generation

Code generation is intended to simplify repetitive development
tasks while preserving developer control.

Generators should:

- Validate identifiers and destination paths.
- Validate namespaces and generated class names.
- Preserve existing application files.
- Produce deterministic output for equivalent inputs.
- Separate content generation from filesystem operations.
- Report failures without silently discarding errors.

Generators should reuse the Core file generation infrastructure
where appropriate.

Generated files should remain readable, maintainable and usable
without requiring Toolkit at runtime unless their functionality
explicitly depends on it.

### Generation workflow

```mermaid
flowchart TD
    Input["Developer input"] --> Validation["Input validation"]
    Validation --> Resolution["Destination resolution"]
    Resolution --> Rendering["Content generation"]
    Rendering --> Writing["File generation"]
    Writing --> Result["Operation result"]
```

Validation should occur before filesystem modifications whenever
possible.

Operations involving multiple files must define their behavior
when only part of the generation process succeeds.

## Configuration ownership

Applications own their configuration and filesystem conventions.

Toolkit should accept configuration through explicit parameters,
configuration objects or application-provided services.

Toolkit must avoid assuming:

- A fixed application directory.
- A specific application namespace.
- A mandatory database engine.
- A specific dependency injection configuration.
- A particular deployment environment.
- The presence of the official Skeleton.

Default conventions may be provided when they remain configurable
and are clearly documented.

## Dependency injection

Toolkit favors explicit constructor injection for services with
external dependencies.

Dependencies should reflect the responsibilities of individual
services.

Interfaces should be introduced when justified by an integration
boundary, multiple implementations or a concrete testing
requirement.

Services should avoid hidden dependencies on global application
state.

## Error handling

Toolkit operations should distinguish between:

- Invalid user input.
- Invalid application configuration.
- Existing destination conflicts.
- Filesystem failures.
- Missing dependencies.
- Unexpected runtime failures.

Exceptions should preserve underlying causes when appropriate.

User-facing diagnostics must avoid exposing credentials,
sensitive configuration values and unnecessary internal details.

## Filesystem safety

Tools that modify files must define their destination and
overwrite behavior explicitly.

Filesystem operations should:

- Validate destination paths.
- Reject invalid file and directory names.
- Prevent unintended file replacement.
- Account for symbolic links and directory junctions.
- Report incomplete operations.
- Respect application-defined boundaries.

Applications remain responsible for providing trusted filesystem
locations and appropriate execution permissions.

## Runtime independence

Applications should be able to use generated components without
installing unnecessary development tools in production.

Toolkit may be installed as a development dependency when its
capabilities are required exclusively during development.

Applications using Toolkit administration capabilities at runtime
must declare the dependency accordingly.

Removing Toolkit from an application must not affect Core
functionality that operates independently of Toolkit.

## Testing strategy

Toolkit development follows a test-driven approach.

### Unit tests

Unit tests verify isolated behavior, including:

- Input validation.
- Identifier and namespace handling.
- Content generation.
- Configuration handling.
- Error conditions.

### Integration tests

Integration tests verify interactions with:

- Core public contracts.
- Composer autoloading.
- Filesystem operations.
- Console execution.
- Application-provided services.

Filesystem tests should use isolated temporary directories and
clean up resources after execution.

Platform-specific behavior should be tested on supported
operating systems.

## Quality requirements

The development environment currently uses:

| Tool | Purpose |
|---|---|
| PHPUnit | Automated testing |
| PHPStan | Maximum-level static analysis |
| PHP_CodeSniffer | PSR-12 compliance |
| Composer | Dependency validation and auditing |

Run Toolkit quality checks from the monorepo root.

```sh
composer check:toolkit
```

Run all monorepo quality checks.

```sh
composer check
```

## Package distribution

Toolkit is developed within the NomadRelay monorepo.

The package is intended to support independent Composer
distribution and versioning.

The current development environment resolves Core through a
local Composer path repository.

Independent distribution requires validation of dependency
resolution outside the monorepo.

Distribution operations are managed externally through
[NomadeDist](https://github.com/Lakamark/nomade-dist).

Toolkit must remain independent of Git distribution tooling
during normal operation.

## Implementation status

The initial foundation currently provides:

- Composer package configuration.
- Local Core dependency resolution.
- PSR-4 autoloading.
- Automated testing infrastructure.
- Core contract availability verification.
- Static analysis and coding standards.
- Monorepo quality check integration.
- [Module and controller generation](generator.md) through Twig, console commands and reusable wizards.
- [Diagnostic execution and reports](diagnostics.md), including Core route checks.
- [Fake diagnostics](../testing/fake-diagnostics.md) for application tests.

The diagnostic console command and administration services remain planned.

## Related documentation

- [Toolkit overview](../../README.md)
- [NomadRelay Core](https://github.com/Lakamark/nomad-relay-core)
- [NomadRelay monorepo](https://github.com/Lakamark/nomad-relay)
- [MIT License](../../LICENSE)
