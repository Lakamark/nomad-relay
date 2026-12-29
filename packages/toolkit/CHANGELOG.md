# Changelog

## 0.1.0-alpha.2 - 2026-12-28

### Added

- Configure module and controller destinations with `GeneratorConfig`.
  Use the default `src/Modules` directory and `App\Modules` namespace
  or provide a custom directory and namespace.
- [Register both generator commands](docs/architecture/generator.md#register-both-commands)
  with `GeneratorCommandFactory` using the bundled Twig templates.

## 0.1.0-alpha.1

First alpha of NomadRelay Toolkit for PHP 8.4.1 and later in the PHP 8.x series.
Public APIs and commands may change between alpha releases.

### Added

- Generate Community modules with `make:module`. Choose explicit routes or
  PHP attributes for HTTP modules and preview changes with `--dry-run`.
- Add controllers to existing modules with `make:controller`.
- Run Core diagnostics through `DiagnosticRunner` or `diagnostic:run`.
- Test modules in process with `ModuleTestApplication` and supply
  predictable diagnostic results with `FakeDiagnostic`.

### Installation

Applications using Composer's default stability policy should explicitly
allow both Toolkit and Core alpha releases. See the
[installation guide](README.md#installing-the-alpha-in-an-application).
