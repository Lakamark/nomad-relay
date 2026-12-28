# Changelog

## 0.1.0-alpha.9 - 2026-12-28

### Added

- Assemble application runtimes with the optional `ApplicationBootstrapper`
  and register application services through `ApplicationProviderInterface`.
- Inspect modules through `ModuleRegistryView` and the optional
  `ApplicationRuntime::$modules` property. Existing two-argument runtime
  construction remains supported.
- Accept read-only registry views in `ModuleListCommand`.
- Report reserved configuration overrides and incompatible application
  factories through dedicated bridge exceptions.

## 0.1.0-alpha.8 - 2026-12-28

### Added

- Load application-specific environment key declarations from trusted
  PHP configuration files through `EnvironmentKeysLoader`.
- Introduce `EnvironmentKeysLoadException` for invalid configuration
  paths, preliminary file opening failures and incompatible return types.
- Execute PHP configuration files in an isolated local variable scope
  while preserving application error handler registration.
- Document PHP environment key declarations and their integration with
  `EnvironmentLoader` and `ApplicationConfig`.
- Resolve PHP configuration paths before execution to prevent
  unintended file selection through PHP's `include_path`.

### Tests

- Cover valid and invalid PHP environment key declarations.
- Verify missing files, invalid paths and preliminary file opening failures.
- Verify error handler restoration, warning delegation and error masks.
- Verify local variable isolation and exception propagation.
- Cover end-to-end environment loading from PHP key declarations,
  environment files and explicit system variables.

## 0.1.0-alpha.7 - 2026-12-27

### Added

- Load optional environment files with registered keys, isolated interpolation,
  bounded reads and explicit exceptions through `EnvironmentLoader`.
- Validate required settings after applying local and system overrides.

### Security

- Redact resolved environment values from PHP exception trace arguments
  during application configuration validation.

## 0.1.0-alpha.6 - 2026-12-27

### Added

- Introduce immutable application configuration through `ApplicationConfig`.
- Add a typed `Environment` enum supporting local, development, testing,
  staging and production environments.
- Validate application names, boolean values and timezone identifiers.
- Normalize application locales and optional regional variants.
- Reject debug mode in production, including when the environment
  is omitted.
- Introduce `InvalidConfigurationException` for invalid application settings.
- Register application configuration in the default dependency injection
  container with support for application-provided overrides.
- Document [application configuration](docs/architecture/configuration.md)
  and constructor injection.

### Tests

- Cover configuration defaults, normalization and validation rules.
- Verify configuration sharing and isolation between containers.
- Verify configuration injection into application services and
  Community modules.

## 0.1.0-alpha.5 - 2026-12-25

### Added

- Implement custom checks with `DiagnosticInterface` and return immutable
  results with success, info, warning or error severity.
- Use `ApplicationFactory::createRuntime()` to inspect the same router that
  handles HTTP requests. Existing `create()` calls still return an application.
- Run [route conflict checks](docs/architecture/diagnostics.md) with
  `RouteConflictDiagnostic` for one generic error per violation.
- Inspect duplicate route names and overlapping HTTP methods with
  `Router::diagnoseRoutes()` or `RouteConflictDetector::detect()`.
- Trace conflicts to application, module and discovered controller
  registrations when origin metadata is available.
- Support custom origins through `RouteRegistrationsProviderInterface`
  while keeping existing route providers compatible.

See [Route diagnostics](docs/architecture/route-diagnostics.md).

## 0.1.0-alpha.4 - 2026-12-25

### Added

- Enable automatic HTTP controller discovery through the
  `#[DiscoverControllers]` module attribute.
- Discover eligible controllers in module-local `Controller`
  directories in deterministic order.
- Resolve discovered controllers and their dependencies through
  the application PSR-11 container.
- Collect controller routes lazily and retain successfully collected
  definitions for the lifetime of the route collection.
- Support discovered controller routes alongside application routes
  and explicitly registered module routes.
- Introduce `InvalidControllerException` and
  `InvalidControllerDiscoveryAttributeError` for invalid controller
  resolution and discovery attribute declarations.

### Changed

- Extend the application factory and router to support optional
  controller route collection.
- Apply existing route name and HTTP method conflict validation
  across all route sources.

### Compatibility

- Controller discovery is opt-in.
- Existing modules retain their routing behavior unless they
  explicitly enable discovery.
- Applications using manual controller registration should review
  overlapping route declarations before enabling discovery.
- Controller discovery requires neither Toolkit nor Skeleton.

### Documentation

- Add a standalone [controller discovery guide](docs/architecture/controller-discovery.md).
- Document controller discovery conventions, dependency injection,
  module activation and route collection behavior.

### Tests

- Cover controller discovery, dependency resolution, route conflicts,
  HTTP application integration and console route listing.
- Extend filesystem test coverage for symbolic links and Windows
  directory junctions.

### Holiday greetings

Happy Holidays from NomadRelay! 🎄

Thank you for following the early development of NomadRelay.
Wishing you a joyful holiday season and a wonderful new year
filled with creativity, discovery and new projects.

## 0.1.0-alpha.3 - 2026-12-22

### Breaking changes

- Move module generation, the `make:module` command and its Twig template
  to Toolkit. Core retains `FileGenerator` and no longer requires Twig.
  See the [migration guide](docs/architecture/generator.md#migrating-module-generation).

### Migration

- Applications that use module generation need Toolkit. Update the command
  and generator imports and point the Twig loader at Toolkit's template directory.
- Applications using Twig directly should declare their own dependency on
  `twig/twig` in Composer.

### Tests

- Improve Windows coverage for symbolic links and resolve temporary directory
  paths before creating test fixtures.

## 0.1.0-alpha.2 - 2026-12-16

This release addresses security vulnerabilities in Symfony dependencies.
No public API changes are introduced.

### Security

- Raise the minimum supported versions of `symfony/http-foundation`,
  `symfony/psr-http-message-bridge` and `symfony/routing` to `8.2.2`
  to address security vulnerabilities affecting earlier releases.

## 0.1.0-alpha.1 - 2026-12-15

This first alpha is intended for evaluation. Public APIs may change.
Review the
[versioning policy](https://github.com/Lakamark/nomad-relay-core/blob/main/docs/public-api.md#versioning) before
upgrading.

### Added

- Register and enable modules, then load them through a PSR-11 container.
- Define HTTP routes with attributes or explicit route definitions and
  process requests through PSR-15 middleware.
- Create a PHP-DI container with overridable HTTP factories and logger.
- Register application console commands and generate module scaffolding.
- Parse dates and times with `StrictDateTimeParser`.

### Changed

- Applications choose their own persistence packages. Projects that used
  Doctrine DBAL or Doctrine Migrations through an earlier Core checkout
  must declare those dependencies directly.
